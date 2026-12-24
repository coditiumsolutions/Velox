-- Add charge fields used by the add/edit charge form.
-- BankName stores the bank or financial institution name.
-- PropertyCharges stores short particulars of property charged or mortgaged.

ALTER TABLE CompanyCharges
    ADD COLUMN BankName VARCHAR(250) NULL AFTER BankType,
    ADD COLUMN PropertyCharges TEXT NULL AFTER ParticularsOfProperty;
