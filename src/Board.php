<?php

namespace CuteApi;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

class Board
{
    private function data(Request $request): array
    {
        $member = Member::current();
        abort_unless($member, 401);
        $tabs = config('cute-api.tabs');
        $tab = $request->input('tab', array_key_first($tabs));
        abort_unless(is_string($tab) && isset($tabs[$tab]), 404);
        $counts = array_fill_keys(array_keys($tabs), 0);
        $contracts = new Contract;
        $groups = [];
        foreach (Route::getRoutes() as $route) {
            $row = $contracts->describe($route);
            if (!$row) {
                continue;
            }
            foreach ($row['tabs'] as $slug) {
                if (!isset($tabs[$slug])) {
                    throw new \LogicException("Unknown Cute API tab: $slug");
                }
                $counts[$slug]++;
            }
            $groups[] = $row;
        }
        if (!$request->has('tab') && !$counts[$tab] && array_sum($counts)) {
            $tab = array_key_first(array_filter($counts));
        }
        $selected = array_filter($groups, fn ($row) => in_array($tab, $row['tabs'], true));
        $identities = array_count_values(array_column($selected, 'identity'));
        $rows = [];
        $conflicts = [];
        foreach ($selected as $row) {
            // All developers share one baseline per endpoint and tab.
            $identity = $row['identity'];
            $row['conflict'] = $identities[$identity] > 1;
            if ($row['conflict']) {
                // Never assign the existing history to a route based on registration order.
                $conflicts[$row['key']][] = $row['label'];
                $identity = 'conflict:'.json_encode([$identity, $row['methods'], $row['domain'], $row['uri']], JSON_THROW_ON_ERROR);
            }
            $id = hash('sha256', ($tab === 'general' ? '' : $tab.'|').$identity);
            $rows[$id] = $row;
        }
        foreach (array_chunk(array_keys($rows), 500) as $ids) {
            $saved = DB::table('cute_api_baselines')->whereIn('id', $ids)->get()->keyBy('id');
            foreach ($ids as $id) {
                $baseline = $saved->get($id);
                [$status, $changes, $breaking] = $rows[$id]['conflict']
                    ? ['Conflict', [], false]
                    : Contract::compare($rows[$id]['fields'], $baseline?->snapshot);
                $rows[$id] += compact('status','changes','breaking') + [
                    'doneBy' => $baseline?->done_by_name,
                    'doneAt' => $baseline?->done_at,
                    'revision' => (int) ($baseline?->revision ?? 0),
                ];
            }
        }
        return compact('rows','tabs','tab','counts','member','conflicts');
    }

    public function index(Request $request)
    {
        if (!Member::current()) {
            $tab = $request->query('tab');
            if (is_string($tab) && isset(config('cute-api.tabs')[$tab])) {
                session()->put('cute-api.tab', $tab);
            }
            return redirect()->route('cute-api.login');
        }
        $data = $this->data($request);
        $feedback = collect();
        foreach (array_chunk(array_keys($data['rows']), 500) as $ids) {
            $feedback = $feedback->concat(DB::table('cute_api_feedback')->whereIn('endpoint_id', $ids)->orderBy('id')->get());
        }
        $data['feedback'] = $feedback->groupBy('endpoint_id');
        return response()->view('cute-api::board', $data)->header('Cache-Control', 'private, no-store');
    }

    private function target(Request $request): array
    {
        $data = $this->data($request);
        $id = $request->input('id');
        abort_unless(is_string($id) && isset($data['rows'][$id]), 404);
        $row = $data['rows'][$id];
        abort_if($row['conflict'], 409, 'Give each route a unique name before tracking changes.');
        abort_unless($row['version'] === $request->input('version'), 409, 'Endpoint changed. Refresh first.');
        return [$data['tab'], $id, $row, $data['member']];
    }

    private function backTo(string $tab, string $id)
    {
        return redirect()->route('cute-api.index', compact('tab'))->withFragment('ep-'.$id);
    }

    public function done(Request $request)
    {
        [$tab, $id, $row, $member] = $this->target($request);
        if ($row['status'] === 'Done') {
            return $this->backTo($tab, $id);
        }
        $values = [
            'snapshot' => $row['snapshot'], 'done_by' => $member->id,
            'done_by_name' => $member->name, 'done_at' => now(),
            'revision' => $row['revision'] + 1,
        ];
        // A concurrent acknowledgment must not replace the first developer's credit.
        if ($row['revision'] === 0) {
            try {
                DB::table('cute_api_baselines')->insert(['id' => $id] + $values);
            } catch (\Illuminate\Database\UniqueConstraintViolationException) {
                abort(409, 'Already acknowledged. Refresh first.');
            }
        } else {
            $updated = DB::table('cute_api_baselines')->where('id', $id)
                ->where('revision', $row['revision'])->update($values);
            abort_unless($updated, 409, 'Acknowledgment changed. Refresh first.');
        }
        return $this->backTo($tab, $id);
    }

    public function feedback(Request $request)
    {
        [$tab, $id, $row, $member] = $this->target($request);
        $body = $request->input('body');
        $kind = $request->input('kind');
        abort_unless(in_array($kind, ['comment','bug'], true) && is_string($body)
            && trim($body) !== '' && mb_strlen($body) <= 4000, 422);
        DB::table('cute_api_feedback')->insert([
            'endpoint_id' => $id, 'version' => $row['version'], 'kind' => $kind,
            'body' => trim($body), 'author' => $member->name, 'author_id' => $member->id,
            'created_at' => now(),
        ]);
        return $this->backTo($tab, $id);
    }

    public function resolve(Request $request)
    {
        [$tab, $id, , $member] = $this->target($request);
        $bug = $request->input('bug');
        abort_unless(is_scalar($bug) && ctype_digit((string) $bug), 422);
        $updated = DB::table('cute_api_feedback')->where('endpoint_id', $id)->where('id', $bug)
            ->where('kind', 'bug')->whereNull('resolved_at')->update(['resolved_at' => now(), 'resolved_by' => $member->id]);
        abort_unless($updated, 404);
        return $this->backTo($tab, $id);
    }

    public function export(Request $request, string $format)
    {
        ['rows' => $rows, 'tab' => $tab, 'tabs' => $tabs] = $this->data($request);
        abort_unless(in_array($format, ['postman','openapi'], true), 404);
        $export = new Export;
        return response()->json($export->$format($tabs[$tab]['title'], $rows), 200, [
            'Content-Disposition' => 'attachment; filename="cute-api-'.$tab.'-'.$format.'.json"',
            'Cache-Control' => 'private, no-store',
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
