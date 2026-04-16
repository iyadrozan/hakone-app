<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\StorePropertyRequest;
use App\Http\Requests\Owner\UpdatePropertyRequest;

class PropertyController extends Controller
{
    public function index(): void {}

    public function create(): void {}

    public function store(StorePropertyRequest $request): void {}

    public function show(string $id): void {}

    public function edit(string $id): void {}

    public function update(UpdatePropertyRequest $request, string $id): void {}

    public function destroy(string $id): void {}
}
