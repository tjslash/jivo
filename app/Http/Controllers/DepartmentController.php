<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDepartmentRequest;
use App\Http\Requests\UpdateDepartmentRequest;
use App\Models\Department;

class DepartmentController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): void
    {
        //
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): void
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreDepartmentRequest $request): void
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(Department $department): void
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Department $department): void
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateDepartmentRequest $request, Department $department): void
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Department $department): void
    {
        //
    }
}
