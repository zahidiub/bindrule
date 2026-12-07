<x-app-layout :title="$client->exists ? 'Edit client' : 'New client'" eyebrow="Client">
    <form method="POST" action="{{ $client->exists ? route('clients.update', $client) : route('clients.store') }}" class="panel grid gap-4 md:grid-cols-2">
        @csrf
        @if ($client->exists) @method('PUT') @endif
        <div>
            <label class="label">Type</label>
            <select class="input" name="type">
                <option value="individual" @selected(old('type', $client->type) === 'individual')>Individual</option>
                <option value="organization" @selected(old('type', $client->type) === 'organization')>Organization</option>
            </select>
        </div>
        <div><label class="label">Legal name</label><input class="input" name="legal_name" value="{{ old('legal_name', $client->legal_name) }}" required></div>
        <div><label class="label">Preferred name</label><input class="input" name="preferred_name" value="{{ old('preferred_name', $client->preferred_name) }}"></div>
        <div><label class="label">Email</label><input class="input" type="email" name="email" value="{{ old('email', $client->email) }}"></div>
        <div><label class="label">Phone</label><input class="input" name="phone" value="{{ old('phone', $client->phone) }}"></div>
        <div><label class="label">City</label><input class="input" name="city" value="{{ old('city', $client->city) }}"></div>
        <div class="md:col-span-2"><label class="label">Address</label><input class="input" name="address" value="{{ old('address', $client->address) }}"></div>
        @if (auth()->user()->hasPermission('clients.view_sensitive'))
            <div>
                <label class="label">Identifier type</label>
                <select class="input" name="identifier_type">
                    @foreach (['cnic' => 'CNIC', 'passport' => 'Passport', 'ntn' => 'NTN', 'other' => 'Other'] as $value => $label)
                        <option value="{{ $value }}" @selected(old('identifier_type', $client->identifier_type) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div><label class="label">Identifier</label><input class="input" name="identifier" value="{{ old('identifier', $client->identifier) }}"></div>
            <div><label class="label">NTN</label><input class="input" name="ntn" value="{{ old('ntn', $client->taxProfile?->ntn) }}"></div>
            <div><label class="label">Filer status</label><input class="input" name="filer_status" value="{{ old('filer_status', $client->taxProfile?->filer_status) }}"></div>
            <div class="md:col-span-2"><label class="label">Tax notes</label><textarea class="input" name="tax_notes" rows="3">{{ old('tax_notes', $client->taxProfile?->notes) }}</textarea></div>
        @endif
        <div>
            <label class="label">Source</label>
            <select class="input" name="source">
                @foreach (['walk_in', 'telephone', 'referral', 'website', 'campaign'] as $source)
                    <option value="{{ $source }}" @selected(old('source', $client->source) === $source)>{{ str_replace('_', ' ', $source) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="label">Relationship owner</label>
            <select class="input" name="owner_employee_id">
                <option value="">Unassigned</option>
                @foreach ($employees as $employee)
                    <option value="{{ $employee->id }}" @selected(old('owner_employee_id', $client->owner_employee_id) == $employee->id)>{{ $employee->name }}</option>
                @endforeach
            </select>
        </div>
        <div><label class="label">Referral</label><input class="input" name="referral_name" value="{{ old('referral_name', $client->referral_name) }}"></div>
        <div>
            <label class="label">Preferred contact</label>
            <select class="input" name="preferred_contact">
                @foreach (['phone', 'email', 'whatsapp', 'in_person'] as $method)
                    <option value="{{ $method }}" @selected(old('preferred_contact', $client->preferred_contact) === $method)>{{ str_replace('_', ' ', $method) }}</option>
                @endforeach
            </select>
        </div>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="consent" value="1"> Privacy consent recorded</label>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="privacy_notice" value="1"> Privacy notice acknowledged</label>
        <label class="flex items-center gap-2 text-sm md:col-span-2"><input type="checkbox" name="confirm_duplicate" value="1"> I checked for duplicates and still want to save</label>
        <div class="md:col-span-2"><button class="btn">Save client</button></div>
    </form>
</x-app-layout>
