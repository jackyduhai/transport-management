<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\Quotation;
use App\Models\User;

class QuotationTest extends TestCase
{
    use RefreshDatabase;

    protected $user;
    protected $token;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create(['role' => 'operator']);
        $this->token = $this->user->createToken('test')->plainTextToken;
    }

    /** @test */
    public function 未认证时无法查看报价单列表()
    {
        $response = $this->getJson('/api/quotations');

        $response->assertStatus(401);
    }

    /** @test */
    public function 认证后可以查看报价单列表()
    {
        $response = $this->withHeader('Authorization', "Bearer $this->token")
                         ->getJson('/api/quotations');

        $response->assertStatus(200)
                 ->assertJson([
                     'success' => true,
                 ])
                 ->assertJsonStructure([
                     'success',
                     'data' => ['data', 'total', 'per_page', 'current_page', 'last_page'],
                 ]);
    }

    /** @test */
    public function 可以查看报价单详情()
    {
        $quotation = Quotation::factory()->create();

        $response = $this->withHeader('Authorization', "Bearer $this->token")
                         ->getJson("/api/quotations/{$quotation->id}");

        $response->assertStatus(200)
                 ->assertJson([
                     'success' => true,
                 ])
                 ->assertJsonPath('data.id', $quotation->id);
    }

    /** @test */
    public function 可以查看报价单历史()
    {
        $quotation = Quotation::factory()->create();

        $response = $this->withHeader('Authorization', "Bearer $this->token")
                         ->getJson("/api/quotations/{$quotation->id}/history");

        $response->assertStatus(200)
                 ->assertJson([
                     'success' => true,
                 ]);
    }

    /** @test */
    public function 重算无关联发货单的报价单返回业务错误()
    {
        $quotation = Quotation::factory()->create(['order_id' => null]);

        $response = $this->withHeader('Authorization', "Bearer $this->token")
                         ->postJson("/api/quotations/{$quotation->id}/recalculate");

        // 无关联发货单时无法重算，返回 422 而不是 500
        $response->assertStatus(422)
                 ->assertJson([
                     'success' => false,
                 ]);
    }

    /** @test */
    public function 批量设置发票状态校验参数()
    {
        $response = $this->withHeader('Authorization', "Bearer $this->token")
                         ->postJson('/api/quotations/batch-invoice', [
                             'ids' => [],
                             'invoice_status' => 'invoiced',
                         ]);

        $response->assertStatus(422);
    }
}
