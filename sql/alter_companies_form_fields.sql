-- Add company form fields used by create/edit.
-- Safe to re-run: skip a column if it already exists.

ALTER TABLE Companies
  ADD COLUMN Province VARCHAR(120) NULL AFTER RegisteredAddress,
  ADD COLUMN SharePaidUp DECIMAL(18,2) NULL AFTER PaidUpCapital;
