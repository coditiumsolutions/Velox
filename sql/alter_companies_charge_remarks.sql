-- Remarks shown on ContentReport for company charge notes.

ALTER TABLE Companies
    ADD COLUMN ChargeRemarks TEXT NULL AFTER LatestForm29Date;
