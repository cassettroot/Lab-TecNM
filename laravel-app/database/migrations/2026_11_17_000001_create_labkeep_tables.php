<?php

use App\Services\DatabaseService;

return new class {
    public function up(): void
    {
        DatabaseService::initDb();
    }

    public function down(): void
    {
        // Las tablas productivas existentes en inventario.db, oficina.db y sistemas.db no se eliminan destructivamente.
    }
};
