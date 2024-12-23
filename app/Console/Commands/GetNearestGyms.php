<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Http\Controllers\ServiceProviderSlotController;
use Illuminate\Http\Request;
use App\User_profile;
use App\User;
use App\Gymdetail;
use JWTAuth;
class GetNearestGyms extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'gyms:getNearest {latitude} {longitude} {token}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fetch nearest gyms for users and send notifications';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return mixed
     */
    public function handle()
    {
    
        try {
            // Get the JWT token from command arguments (pass the token when running the command)
            $token = $this->argument('token'); // You can pass the token as an argument when running the command

            if (!$token) {
                $this->error('JWT token not provided.');
                return 1;
            }

            // Parse the token to authenticate the user
            $user = JWTAuth::setToken($token)->authenticate(); // Authenticate the user with the provided token

            if (!$user) {
                $this->error('User could not be authenticated.');
                return 1;
            }

            // Log the user in (simulate authentication)
            \Auth::login($user);

            // Fetch user's profile
            $customerProfile = User_profile::where('user_id', $user->id)->first();

            if (!$customerProfile) {
                $this->error('User profile not found.');
                return 1;
            }

            $customerLatitude = $customerProfile->latitude ?? 0; // Default to 0 if not set
            $customerLongitude = $customerProfile->longitude ?? 0; // Default to 0 if not set

            if (!$customerLatitude || !$customerLongitude) {
                $this->error('User location is not set.');
                return 1;
            }

            // Define the radius in meters (e.g., 6000 meters)
            $radius = 6000;

            // Find gyms within the radius
            $gyms = Gymdetail::selectRaw(
                "id, name, latitude, longitude,
                ( 6371000 * acos( cos( radians(?) ) *
                  cos( radians(latitude) ) *
                  cos( radians(longitude) - radians(?) ) +
                  sin( radians(?) ) *
                  sin( radians(latitude) ) ) ) AS distance",
                [$customerLatitude, $customerLongitude, $customerLatitude]
            )
                ->having("distance", "<", $radius)
                ->orderBy("distance")
                ->get();

            if ($gyms->isEmpty()) {
                $this->info('No gyms found nearby within the radius.');
                return 0;
            }

            // Get the closest gym
            $closestGym = $gyms->first();
            $this->info("Nearest gym retrieved: " . $closestGym->name);

            // Prepare notification (mock logic)
            $message = "The closest gym to your location is " . $closestGym->name . ". Check it out!". $closestGym;

            $this->info($message);

            return 0; // Success

        } catch (\Exception $e) {
            $this->error("An error occurred: " . $e->getMessage());
            \Log::error("Error in GetNearestGyms Command: " . $e->getMessage());
            return 1; // Failure
        }
    }
}

