<?php

namespace Tests\Feature\Controller;

use App\Company;
use App\Http\Controllers\CompanyController;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CompanyControllerTest extends TestCase
{
    #[Test]
    public function it_forbids_updates_to_a_company_without_membership()
    {
        $this->actingAs($this->user);
        $activeCompany = $this->company->only(['id', 'name']);
        $otherCompany = factory(Company::class)->create();
        $original = $otherCompany->refresh()->getAttributes();

        $this->withSession(['user.company' => $activeCompany])
            ->putJson(action([CompanyController::class, 'update'], $otherCompany), [
                'email' => 'new-company@example.test',
                'iban' => 'DE001234',
            ])
            ->assertForbidden()
            ->assertSessionHas('user.company', $activeCompany);

        $this->assertSame($original, $otherCompany->fresh()->getAttributes());
    }

    #[Test]
    public function it_updates_a_company_that_the_user_belongs_to()
    {
        $this->actingAs($this->user)
            ->put(action([CompanyController::class, 'update'], $this->company), [
                'email' => $this->company->email,
                'name' => 'Neuer Firmenname',
            ])
            ->assertRedirect()
            ->assertSessionHas('user.company.name', 'Neuer Firmenname');

        $this->assertSame('Neuer Firmenname', $this->company->fresh()->name);
    }
}
