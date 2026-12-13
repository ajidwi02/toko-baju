<?php

namespace App\Http\Controllers;

use App\Http\Requests\AddressRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AddressController extends Controller
{
    public function index(Request $request)
    {
        $addresses = $request->user()->addresses()
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->get();

        return view('addresses.index', compact('addresses'));
    }

    public function create()
    {
        return view('addresses.create');
    }

    public function store(AddressRequest $request)
    {
        $user = $request->user();
        $data = $request->validated();

        DB::transaction(function () use ($user, $data) {
            $isDefault = (bool) ($data['is_default'] ?? false);

            // Alamat pertama otomatis menjadi default.
            if (! $user->addresses()->exists()) {
                $isDefault = true;
            }

            if ($isDefault) {
                $user->addresses()->update(['is_default' => false]);
            }

            $user->addresses()->create($this->payload($data, $isDefault));
        });

        return redirect()->route('addresses.index')->with('success', 'Alamat berhasil ditambahkan.');
    }

    public function edit(Request $request, $address)
    {
        $model = $request->user()->addresses()->findOrFail($address);

        return view('addresses.edit', ['address' => $model]);
    }

    public function update(AddressRequest $request, $address)
    {
        $user = $request->user();
        $model = $user->addresses()->findOrFail($address);
        $data = $request->validated();
        $isDefault = (bool) ($data['is_default'] ?? false);

        DB::transaction(function () use ($user, $model, $data, $isDefault) {
            if ($isDefault) {
                $user->addresses()
                    ->where('id', '!=', $model->id)
                    ->update(['is_default' => false]);
            }

            $model->update($this->payload($data, $isDefault));
        });

        return redirect()->route('addresses.index')->with('success', 'Alamat berhasil diperbarui.');
    }

    public function destroy(Request $request, $address)
    {
        $user = $request->user();
        $model = $user->addresses()->findOrFail($address);

        DB::transaction(function () use ($user, $model) {
            $wasDefault = $model->is_default;
            $model->delete();

            // Jaga agar tetap ada satu default bila alamat default dihapus.
            if ($wasDefault) {
                $newest = $user->addresses()->latest('id')->first();
                if ($newest !== null) {
                    $newest->update(['is_default' => true]);
                }
            }
        });

        return redirect()->route('addresses.index')->with('success', 'Alamat berhasil dihapus.');
    }

    private function payload(array $data, bool $isDefault): array
    {
        return [
            'label' => $data['label'],
            'recipient_name' => $data['recipient_name'],
            'phone' => $data['phone'],
            'province' => $data['province'],
            'city' => $data['city'],
            'district' => $data['district'] ?? null,
            'postal_code' => $data['postal_code'],
            'address_line' => $data['address_line'],
            'is_default' => $isDefault,
        ];
    }
}
