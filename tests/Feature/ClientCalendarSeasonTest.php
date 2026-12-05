<?php

namespace Tests\Feature;

use App\Models\BusinessCalendar;
use App\Models\BusinessPattern;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ClientCalendarSeasonTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // 既存マイグレーションにMySQL専用SQL(ビュー)があり SQLite で全件流せないため、
        // このテストで使うテーブルだけを作成する
        Schema::create('business_patterns', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name', 50);
            $table->string('description', 255)->nullable();
            $table->boolean('is_open')->default(true);
            $table->time('open_time')->nullable();
            $table->time('close_time')->nullable();
            $table->string('color', 7)->nullable();
            $table->unsignedBigInteger('create_user_id');
            $table->unsignedBigInteger('update_user_id')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('business_calendars', function (Blueprint $table) {
            $table->id();
            $table->date('date')->unique();
            $table->unsignedBigInteger('business_pattern_id');
            $table->smallInteger('season_year');
            $table->boolean('is_peak')->default(false);
            $table->string('memo', 255)->nullable();
            $table->unsignedBigInteger('create_user_id');
            $table->unsignedBigInteger('update_user_id')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_season_year_switches_in_november(): void
    {
        $this->assertSame(2025, BusinessCalendar::seasonYearFor(Carbon::parse('2026-04-30')));
        $this->assertSame(2025, BusinessCalendar::seasonYearFor(Carbon::parse('2026-10-31')));
        $this->assertSame(2026, BusinessCalendar::seasonYearFor(Carbon::parse('2026-11-01')));
        $this->assertSame(2026, BusinessCalendar::seasonYearFor(Carbon::parse('2026-12-31')));
        $this->assertSame(2026, BusinessCalendar::seasonYearFor(Carbon::parse('2027-01-01')));
    }

    public function test_calendar_shows_last_season_until_october(): void
    {
        Carbon::setTestNow('2026-10-31 12:00:00');

        $this->get('/calendar')
            ->assertOk()
            ->assertSee('2025-2026シーズン')
            ->assertSee('2025年12月')
            ->assertSee('2026年4月')
            ->assertDontSee('2026年12月');
    }

    public function test_calendar_switches_to_next_season_in_november(): void
    {
        Carbon::setTestNow('2026-11-01 00:00:00');

        $this->get('/calendar')
            ->assertOk()
            ->assertSee('2026-2027シーズン')
            ->assertSee('2026年12月')
            ->assertSee('2027年4月')
            ->assertDontSee('2025年12月')
            ->assertSee('営業期間は決まり次第お知らせいたします');
    }

    public function test_calendar_shows_business_period_from_calendar_data(): void
    {
        Carbon::setTestNow('2026-11-15 09:00:00');

        $pattern = BusinessPattern::forceCreate([
            'code' => 'WEEKDAY', 'name' => '平日', 'is_open' => true,
            'open_time' => '05:00:00', 'close_time' => '18:00:00', 'color' => '#3B82F6',
            'create_user_id' => 1,
        ]);
        foreach (['2026-12-12', '2027-01-10', '2027-04-04'] as $date) {
            BusinessCalendar::forceCreate([
                'date' => $date, 'business_pattern_id' => $pattern->id,
                'season_year' => 2026, 'create_user_id' => 1,
            ]);
        }

        $this->get('/calendar')
            ->assertOk()
            ->assertSee('営業期間：2026年12月12日〜2027年4月4日')
            ->assertSee('※4月5日以降はシーズン終了のため休業いたします');
    }
}
