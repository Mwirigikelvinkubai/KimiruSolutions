-- Demo data. Run this once if you want sample services and clients to play with.
-- The installer runs this automatically on first install.

INSERT IGNORE INTO services (id, name, description) VALUES
  (1, 'Sales',              'Field sales and reseller activations'),
  (2, 'Property management','Tenant issues, inspections, maintenance'),
  (3, 'Stock audit',        'Inventory counts and variance reporting');

INSERT IGNORE INTO service_fields (service_id, field_key, label, field_type, is_required, display_order, options) VALUES
  (1, 'units_sold', 'Units sold', 'number', 1, 1, NULL),
  (1, 'revenue',    'Revenue',    'number', 1, 2, NULL),
  (1, 'channel',    'Channel',    'select', 0, 3, 'retail,reseller,direct,online');

INSERT IGNORE INTO service_fields (service_id, field_key, label, field_type, is_required, display_order, options) VALUES
  (2, 'tenant_name', 'Tenant',  'text',     1, 1, NULL),
  (2, 'unit_no',     'Unit #',  'text',     1, 2, NULL),
  (2, 'issue',       'Issue',   'textarea', 1, 3, NULL),
  (2, 'status',      'Status',  'select',   1, 4, 'open,in_progress,resolved,escalated');

INSERT IGNORE INTO service_fields (service_id, field_key, label, field_type, is_required, display_order, options) VALUES
  (3, 'sku',          'SKU',          'text',   1, 1, NULL),
  (3, 'expected_qty', 'Expected qty', 'number', 1, 2, NULL),
  (3, 'counted_qty',  'Counted qty',  'number', 1, 3, NULL),
  (3, 'variance',     'Variance',     'number', 0, 4, NULL);

INSERT IGNORE INTO clients (id, name, contact_email, contact_phone) VALUES
  (1, 'Alpha Retail Ltd',  'finance@alpha.example',    '+254700000001'),
  (2, 'Bravo Apartments',  'admin@bravoapt.example',   '+254700000002'),
  (3, 'Charlie Stockists', 'ops@charliestock.example', '+254700000003');
