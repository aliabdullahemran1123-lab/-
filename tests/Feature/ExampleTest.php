<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * يتحقق من عرض الصفحة الرئيسية للموظف؛ ينجح بظهور العلامة ومحتوى العربية واتجاه RTL.
     * يمثّل $registrar المستخدم المسجّل و$response نتيجة الطلب.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $registrar = User::factory()->create(['role' => 'registrar']);
        $response = $this->actingAs($registrar)->get('/');

        $response
            ->assertOk()
            ->assertSee('VERIXA')
            ->assertSee('dir="rtl"', false)
            ->assertSee('نظام التوثيق الأكاديمي');
    }
}
