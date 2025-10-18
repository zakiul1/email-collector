<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Job;
use App\Jobs\RunScrapeJob;

class JobController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'query' => 'required|string|max:255',
            'count' => 'required|integer|min:1|max:50'
        ]);

        $job = Job::create([
            'query' => $data['query'],
            'requested_count' => $data['count'],
            'status' => 'queued'
        ]);

        dispatch(new RunScrapeJob($job->id));

        return response()->json(['id' => $job->id], 201);
    }

    public function show(Job $job)
    {
        $sites = $job->sites()->with('emails')->get()
            ->map(fn($s) => [
                'id' => $s->id,
                'url' => $s->url,
                'visited_at' => $s->visited_at,
                'error' => $s->error,
                'emails' => $s->emails->pluck('email')->values()
            ]);

        return response()->json([
            'job' => [
                'id' => $job->id,
                'query' => $job->query,
                'requested_count' => $job->requested_count,
                'status' => $job->status,
                'error' => $job->error,
                'created_at' => $job->created_at
            ],
            'sites' => $sites
        ]);
    }

    public function cancel(Job $job)
    {
        // mark to stop; worker will check this flag
        $job->update(['should_stop' => true]);

        // if it's still queued, mark cancelled right away
        if ($job->status === 'queued') {
            $job->update(['status' => 'cancelled']);
        }

        return response()->json(['ok' => true, 'status' => $job->status]);
    }

}