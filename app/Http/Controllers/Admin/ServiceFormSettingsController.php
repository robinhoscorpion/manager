<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Support\ServiceFormFields;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ServiceFormSettingsController extends Controller
{
    public function index()
    {
        return Inertia::render('Admin/Settings/ServiceForm', [
            'settings' => Setting::serviceForm(),
            'fields' => ServiceFormFields::forSettings(Setting::where('key', 'service_form')->value('value')['fields'] ?? null),
            'sections' => ServiceFormFields::SECTIONS,
        ]);
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'relationship_field' => 'required|boolean',
            'fields' => 'sometimes|array',
            'fields.*.visible' => 'boolean',
            'fields.*.required' => 'boolean',
        ]);

        $current = Setting::where('key', 'service_form')->value('value');
        $current = is_array($current) ? $current : [];

        $value = array_merge($current, ['relationship_field' => $validated['relationship_field']]);
        if (array_key_exists('fields', $validated)) {
            // Só campos do catálogo; travas (nome) e coerências são aplicadas pelo resolve()
            $fields = array_intersect_key($validated['fields'], ServiceFormFields::catalog());
            $value['fields'] = ServiceFormFields::resolve($fields);
        }

        Setting::updateOrCreate(['key' => 'service_form'], ['value' => $value]);

        return redirect()->back()->with('success', 'Configurações da ficha de atendimento atualizadas!');
    }
}
