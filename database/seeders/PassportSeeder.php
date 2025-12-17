<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Laravel\Passport\ClientRepository;
use Laravel\Passport\Client;

class PassportSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Check if personal access client already exists
        $personalAccessClient = Client::where('personal_access_client', true)->first();
        
        if (!$personalAccessClient) {
            // Use ClientRepository to create personal access client
            $clientRepository = new ClientRepository();
            $clientRepository->createPersonalAccessClient(
                null, 
                'Calendar App Personal Access Client', 
                config('app.url')
            );
        }
    }
}