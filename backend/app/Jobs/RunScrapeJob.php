<?php

namespace App\Jobs;

use App\Models\Job;
use App\Models\Site;
use App\Models\SiteEmail;
use App\Services\ScrapeService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class RunScrapeJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $jobId;

    public function __construct(int $jobId)
    {
        $this->jobId = $jobId;
    }

    public function handle(ScrapeService $svc): void
    {
        $job = Job::findOrFail($this->jobId);

        // If cancelled before starting, exit early
        if (property_exists($job, 'should_stop') && $job->should_stop) {
            $job->update(['status' => 'cancelled']);
            return;
        }

        $job->update(['status' => 'running', 'error' => null]);

        try {
            // 1) search for top N URLs
            $urls = $svc->search($job->query, $job->requested_count);

            // 2) create Site rows first so the UI can show total for progress
            $sites = [];
            foreach ($urls as $u) {
                $sites[] = Site::create(['job_id' => $job->id, 'url' => $u]);
            }

            // 3) visit each site
            foreach ($sites as $site) {
                // Check for cancel between each site
                $job->refresh();
                if (property_exists($job, 'should_stop') && $job->should_stop) {
                    $job->update(['status' => 'cancelled']);
                    return;
                }

                try {
                    $html = $svc->fetchHtml($site->url);

                    if (!$html) {
                        $site->update(['visited_at' => now(), 'error' => 'Fetch failed or non-HTML']);
                        // short polite delay
                        usleep(400_000);
                        continue;
                    }

                    $emails = $svc->extractEmails($html);

                    foreach ($emails as $em) {
                        SiteEmail::create(['site_id' => $site->id, 'email' => $em]);
                    }

                    $site->update(['visited_at' => now()]);
                } catch (\Throwable $perSite) {
                    // mark site error but keep the job running
                    $site->update([
                        'visited_at' => now(),
                        'error' => $perSite->getMessage(),
                    ]);
                }

                // short polite delay between sites
                usleep(400_000);
            }

            // 4) done
            $job->update(['status' => 'completed']);
        } catch (\Throwable $e) {
            $job->update(['status' => 'failed', 'error' => $e->getMessage()]);
        }
    }
}