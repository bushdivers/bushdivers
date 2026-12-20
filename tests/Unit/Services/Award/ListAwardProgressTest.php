<?php

namespace Tests\Unit\Services\Award;

use App\Models\Airport;
use App\Models\Enums\PirepState;
use App\Models\Pirep;
use App\Models\User;
use App\Services\Awards\ListAwardProgress;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ListAwardProgressTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-15 12:00:00');
        Artisan::call('db:seed --class=AwardSeeder');
        $this->user = User::factory()->create([
            'flights' => 60,
            'flights_time' => 130, // 2 h 10 min
            'created_at' => '2026-05-01 00:00:00',
        ]);
    }

    /** @return array<int, array<string, mixed>> */
    private function awards(): array
    {
        return collect(app(ListAwardProgress::class)->execute($this->user))->keyBy('id')->all();
    }

    public function test_marks_earned_awards_with_their_date_when_known(): void
    {
        DB::table('award_user')->insert([
            ['user_id' => $this->user->id, 'award_id' => 4, 'created_at' => '2026-11-09 10:00:00'],
            ['user_id' => $this->user->id, 'award_id' => 2, 'created_at' => null],
        ]);

        $awards = $this->awards();

        $this->assertTrue($awards[4]['earned']);
        $this->assertSame('2026-11-09T10:00:00+00:00', $awards[4]['earnedAt']);
        $this->assertTrue($awards[2]['earned']);
        $this->assertNull($awards[2]['earnedAt']);
        $this->assertFalse($awards[6]['earned']);
    }

    public function test_measures_progress_from_the_pilots_career(): void
    {
        $airport = Airport::factory()->create();
        Pirep::factory()->create(['user_id' => $this->user->id, 'state' => PirepState::ACCEPTED, 'distance' => 300, 'arrival_airport_id' => $airport->id]);
        Pirep::factory()->create(['user_id' => $this->user->id, 'state' => PirepState::ACCEPTED, 'distance' => 150, 'arrival_airport_id' => $airport->id]);
        Pirep::factory()->create(['user_id' => $this->user->id, 'state' => PirepState::REJECTED, 'distance' => 900]);

        $awards = $this->awards();

        $this->assertSame(['current' => 60, 'target' => 100], $awards[6]['progress']);   // 100 flights
        $this->assertSame(['current' => 50, 'target' => 50], $awards[4]['progress']);    // capped at the target
        $this->assertSame(['current' => 2, 'target' => 50], $awards[5]['progress']);     // 50 hours
        $this->assertSame(['current' => 7, 'target' => 12], $awards[1]['progress']);     // 1 year service
        $this->assertSame(['current' => 450, 'target' => 500], $awards[17]['progress']); // 500 nm
        $this->assertSame(['current' => 1, 'target' => 50], $awards[13]['progress']);    // 50 airports
        $this->assertNull($awards[12]['progress']);                                       // Patreon
        $this->assertSame('Fly 100 flights', $awards[6]['description']);
        $this->assertNull($awards[12]['description']);
    }
}
