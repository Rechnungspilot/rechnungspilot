<?php

namespace Tests\Feature\Api\Contacts;

use App\Company;
use PHPUnit\Framework\Attributes\Test;
use App\Contacts\Contact;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Http\Response;
use Tests\TestCase;

class ContactControllerTest extends TestCase
{
    #[Test]
    public function it_forbids_creating_a_contact_for_a_company_without_membership()
    {
        $this->signIn();
        $otherCompany = factory(Company::class)->create();
        $email = 'new-contact@example.test';

        $this->postJson(route('api.companies.contacts.store', $otherCompany), [
            'firstname' => 'Vorname',
            'lastname' => 'Nachname',
            'email' => $email,
            'address' => 'Musterstrasse 1',
            'postcode' => '12345',
            'city' => 'Musterstadt',
        ])->assertForbidden();

        $this->assertDatabaseMissing('contacts', ['email' => $email]);
    }

    /**
     */
    #[Test]
    public function it_can_get_the_models_for_a_company()
    {
        $this->signIn();

        $existing_count = Contact::where('company_id', $this->user->company_id)->count();

        $contact = factory(Contact::class)->create([
            'company_id' => $this->user->company_id,
        ]);

        $response = $this->get(route('api.companies.contacts.index', [
            'company' => $this->user->company_id
        ]));

        $response->assertJsonCount($existing_count + 1, 'data');
    }

    /**
     */
    #[Test]
    public function it_can_create_a_model_for_a_company()
    {
        $this->signIn();

        $response = $this->post(route('api.companies.contacts.store', [
            'company' => $this->user->company_id
        ]), [
            'firstname' => 'Vorname',
            'lastname' => 'Nachname',
            'company' => 'Firma',
            'email' => 'email@firma.de',
            'address' => 'Musterstrasse 1',
            'postcode' => '12345',
            'city' => 'Musterstadt',
        ]);

        $response->assertStatus(Response::HTTP_CREATED)
            ->assertJsonPath('company_id', $this->company->id)
            ->assertJsonPath('company', 'Firma');
    }

    #[Test]
    public function it_serializes_a_person_without_the_tenant_company()
    {
        $this->signIn();

        $this->postJson(route('api.companies.contacts.store', $this->company), [
            'firstname' => 'Vorname',
            'lastname' => 'Nachname',
            'email' => 'person@example.test',
            'address' => 'Musterstrasse 1',
            'postcode' => '12345',
            'city' => 'Musterstadt',
        ])->assertCreated()
            ->assertJsonPath('name', 'Nachname, Vorname')
            ->assertJsonMissingPath('company');
    }

    /**
     */
    #[Test]
    public function it_can_get_a_model_for_a_company()
    {
        $this->withoutExceptionHandling();

        $this->signIn();

        $contact = $this->company->contacts()->first();

        $response = $this->get(route('api.companies.contacts.show', [
            'company' => $this->user->company_id,
            'contact' => $contact->id
        ]));

        $response->assertStatus(Response::HTTP_OK)
            ->assertJson([
                'id' => $contact->id,
            ]);
    }
}
