-- Run once on an existing wbdv_dashboard database before using the updated checkout.
ALTER TABLE orders
  ADD COLUMN payment_status ENUM('pending','simulated_authorized','paid')
  NOT NULL DEFAULT 'pending' AFTER status;
