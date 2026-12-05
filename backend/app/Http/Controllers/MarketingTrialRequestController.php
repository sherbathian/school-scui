<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class MarketingTrialRequestController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'intent' => ['required', Rule::in(['Free trial', 'Walkthrough', 'General enquiry'])],
            'name' => ['required', 'string', 'max:150'],
            'institute_name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:190'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^[+()0-9 .-]+$/', 'regex:/[0-9]/'],
            'message' => ['nullable', 'string', 'max:2000'],
        ]);

        $message = 'Request type: '.$data['intent'];
        if (isset($data['message'])) {
            $message .= "\n\n".$data['message'];
        }

        DB::table('demo_requests')->insert([
            'name' => $data['name'],
            'institute_name' => $data['institute_name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'message' => $message,
            'source_site' => 'schoolhouse.pk',
            'status' => 'new',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->to(route('marketing.home').'/#contact')
            ->with('marketing_success', 'Your request has been received. Our team will be in touch.');
    }
}
