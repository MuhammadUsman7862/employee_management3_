<?php

namespace Tests\Feature;

use App\Models\Employee;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NPlusOneDemoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->authenticateAsAdmin();
    }

    public function test_demo_shows_that_eager_loading_uses_fewer_queries(): void
    {
        Employee::factory()->count(10)->create();

        $this->get(route('demo.n-plus-one'))
            ->assertOk()
            ->assertViewHas('simple', fn ($data) => $data['lazy']['count'] > $data['eager']['count'] && $data['eager']['count'] <= 3)
            ->assertViewHas('nested', fn ($data) => $data['lazy']['count'] > $data['eager']['count'] && $data['eager']['count'] <= 3);
    }

    public function test_lazy_query_count_grows_with_data_but_eager_stays_the_same(): void
    {
        Employee::factory()->count(5)->create();
        $few = $this->get(route('demo.n-plus-one'))->viewData('simple');

        Employee::factory()->count(5)->create();
        $many = $this->get(route('demo.n-plus-one'))->viewData('simple');

        $this->assertGreaterThan($few['lazy']['count'], $many['lazy']['count']);
        $this->assertSame($few['eager']['count'], $many['eager']['count']);
    }
}
