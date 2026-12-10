<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CustomerResource;
use App\Models\Customer;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    /** GET /api/customers?search=&per_page= */
    public function index(Request $request)
    {
        $customers = Customer::query()
            ->withCount('orders')
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = '%'.$request->string('search').'%';
                $query->where(function ($q) use ($search) {
                    $q->where('first_name', 'ilike', $search)
                        ->orWhere('last_name', 'ilike', $search)
                        ->orWhere('email', 'ilike', $search);
                });
            })
            ->orderBy('last_name')
            ->paginate(min($request->integer('per_page', 15), 100))
            ->withQueryString();

        return CustomerResource::collection($customers);
    }

    /** GET /api/customers/{customer} */
    public function show(Customer $customer): CustomerResource
    {
        $customer->loadCount('orders');

        return new CustomerResource($customer);
    }

    /** POST /api/customers */
    public function store(Request $request): CustomerResource
    {
        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:180', 'unique:customers,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'city' => ['nullable', 'string', 'max:100'],
            'country' => ['nullable', 'string', 'max:100'],
        ]);

        $customer = Customer::create($data);

        return new CustomerResource($customer);
    }
}
