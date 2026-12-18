<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;

class DeliveryOrderTest extends TestCase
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
    public function 未认证时无法查看发货单列表()
    {
        $response = $this->getJson('/api/delivery-orders');

        $response->assertStatus(401);
    }

    /** @test */
    public function 认证后可以查看发货单列表()
    {
        $response = $this->withHeader('Authorization', "Bearer $this->token")
                         ->getJson('/api/delivery-orders');

        $response->assertStatus(200)
                 ->assertJson([
                     'success' => true,
                 ])
                 ->assertJsonStructure([
                     'success',
                     'data' => [
                         'items',
                         'pagination' => ['total', 'per_page', 'current_page', 'last_page'],
                     ],
                 ]);
    }

    /** @test */
    public function 运费试算要求提供商品明细()
    {
        $response = $this->withHeader('Authorization', "Bearer $this->token")
                         ->postJson('/api/delivery-orders/calculate-freight', [
                             'province_code' => '110000',
                         ]);

        $response->assertStatus(422);
    }

    /** @test */
    public function 运费试算在无匹配规则时返回业务错误()
    {
        $response = $this->withHeader('Authorization', "Bearer $this->token")
                         ->postJson('/api/delivery-orders/calculate-freight', [
                             'province_code' => '990000',
                             'city_code' => '990100',
                             'items' => [
                                 [
                                     'goods_name' => '测试商品',
                                     'total_weight' => 1000,
                                     'is_free_freight' => false,
                                 ],
                             ],
                         ]);

        // 未配置规则时返回 422（业务校验失败），而不是 500
        $response->assertStatus(422)
                 ->assertJson([
                     'success' => false,
                 ]);
    }

    /** @test */
    public function 发货单号重复校验接口可用()
    {
        $response = $this->withHeader('Authorization', "Bearer $this->token")
                         ->getJson('/api/check-order-no?order_no=SYP-FH-202601010001');

        $response->assertStatus(200)
                 ->assertJsonStructure(['success', 'exists']);
    }
}
