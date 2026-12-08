<?php

namespace App\Console\Commands;

use App\Models\Olt;
use App\Services\OltOnuPoller;
use Illuminate\Console\Command;

class PollOltOnus extends Command
{
    protected $signature = 'olt:poll-onus {--olt= : Poll only this enabled OLT ID}';

    protected $description = 'Read PON interfaces and ONU telemetry from enabled OLTs over SNMP';

    public function handle(OltOnuPoller $poller): int
    {
        $devices = Olt::query()->where('is_active', true)->where('snmp_monitoring_enabled', true);
        if ($id = $this->option('olt')) {
            $devices->whereKey($id);
        }

        $status = self::SUCCESS;
        foreach ($devices->lazyById() as $olt) {
            $result = $poller->poll($olt);
            $message = $olt->name.' — '.$result['message'];

            if ($result['success']) {
                $this->info($message);
            } else {
                $this->error($message);
                $status = self::FAILURE;
            }
        }

        return $status;
    }
}
