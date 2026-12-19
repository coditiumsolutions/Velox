-- Other shareholders for each company.
-- Safe to re-run.

CREATE TABLE IF NOT EXISTS CompanyShareholders (
    ShareholderID INT AUTO_INCREMENT PRIMARY KEY,
    CompanyID INT NOT NULL,
    ShareholderName VARCHAR(250) NOT NULL,
    FatherOrHusbandName VARCHAR(250) NULL,
    Address VARCHAR(500) NULL,
    Nationality VARCHAR(100) NULL,
    CNICNumber VARCHAR(15) NULL,
    FolioNo VARCHAR(50) NULL,
    NoOfShares BIGINT DEFAULT 0,
    DateOfJoining DATE NULL,
    DateOfCeasing DATE NULL,
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT FK_CompanyShareholders_Companies
        FOREIGN KEY (CompanyID)
        REFERENCES Companies(CompanyID)
        ON DELETE CASCADE
        ON UPDATE CASCADE,

    INDEX IDX_Shareholder_Company (CompanyID)
) ENGINE=InnoDB;
