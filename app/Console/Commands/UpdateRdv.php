<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\{Notification};

class UpdateRdv extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:update-rdv';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        // Récupérer les notifications où le rendez-vous est arrivé
        $notifications = Notification::where('lu', false)
            ->whereDate('rdv', '=', now()->toDateString()) // Inclure uniquement les rdv d'aujourd'hui
            // ->orWhere(function ($query) {
            //     $query->where('lu', false)
            //           ->whereDate('rdv', '<', now()->toDateString()); // Inclure les rdv passés
            // })
            ->get();
    
        foreach ($notifications as $notification) {
            // Mettre à jour le champ 'lu' à true
            $notification->lu = true;
            $notification->save();
        }
    
        $this->info('Notifications updated successfully.');
    }
    
}
