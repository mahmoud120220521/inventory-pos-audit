<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ListPerformanceTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->admin = User::where('email', 'admin@test.com')->firstOrFail();
        $this->actingAs($this->admin);
    }

    private function queriesFor(string $url): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get($url)->assertOk();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    }

    public function test_category_pages_use_the_same_number_of_queries_with_more_categories(): void
    {
        $urls = [route('categories.index'), route('categories.create'), route('products.create')];
        foreach ($urls as $url) {
            $this->get($url)->assertOk();
        }
        $before = array_map($this->queriesFor(...), $urls);

        Category::factory()->count(20)->create(['created_by' => $this->admin->id]);

        $this->assertSame($before, array_map($this->queriesFor(...), $urls));
    }

    public function test_an_array_search_term_is_ignored(): void
    {
        $this->get(route('products.index', ['q' => ['a']]))->assertOk();
    }

    public function test_product_list_is_paginated_and_searchable(): void
    {
        $category = Category::firstOrFail();
        Product::factory()->count(30)->create(['category_id' => $category->id, 'created_by' => $this->admin->id]);
        $last = Product::factory()->create([
            'category_id' => $category->id,
            'created_by' => $this->admin->id,
            'product_name' => 'Zebra Label Printer',
        ]);
        $total = Product::count();

        $response = $this->get(route('products.index'))->assertOk()->assertDontSee('Zebra Label Printer');
        $this->assertCount(25, $response->viewData('products'));
        $this->assertSame($total, $response->viewData('stats')['total_products']);

        $this->get(route('products.index', ['q' => 'Zebra']))->assertOk()->assertSee($last->product_name);
    }
}
