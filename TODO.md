# TODO

- [x] Add DB migration for `payments.method` (Cash/Momo) or alternative schema.
- [x] Update `Payment` model fillable + (optionally) helper methods.
- [x] Add UI fields to enter Net Paid and select payment method in order edit/preview.
- [x] Update Livewire order checkout/save logic to create/update `payments` rows using the entered values.
- [x] Update POS checkout flow if it must capture net paid before order is saved.
- [x] Update invoice template to display Net Paid split by method and balance.
- [x] Run basic checks: php artisan migrate (or at least ensure migrations compile).