@echo off

cd /d D:\MyProject\2026\AJPLAST\Projects\Produksi\backend

"C:\xampp\php\php.exe" artisan queue:work database --stop-when-empty --sleep=3 --tries=3
