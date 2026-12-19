-- Context report contents: key/value configs and company selections.
-- Safe to re-run.

CREATE TABLE IF NOT EXISTS Configurations (
    ConfigID INT AUTO_INCREMENT PRIMARY KEY,
    ConfigKey VARCHAR(100) NOT NULL,
    ConfigValue VARCHAR(250) NOT NULL,
    SortOrder INT NOT NULL DEFAULT 0,
    IsActive TINYINT(1) NOT NULL DEFAULT 1,
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY UQ_Config_Key_Value (ConfigKey, ConfigValue),
    INDEX IDX_Config_Key (ConfigKey)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS CompanyReportContents (
    CompanyReportContentID INT AUTO_INCREMENT PRIMARY KEY,
    CompanyID INT NOT NULL,
    ConfigID INT NOT NULL,
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT FK_CompanyReportContents_Companies
        FOREIGN KEY (CompanyID)
        REFERENCES Companies(CompanyID)
        ON DELETE CASCADE
        ON UPDATE CASCADE,

    CONSTRAINT FK_CompanyReportContents_Configurations
        FOREIGN KEY (ConfigID)
        REFERENCES Configurations(ConfigID)
        ON DELETE CASCADE
        ON UPDATE CASCADE,

    UNIQUE KEY UQ_Company_Content (CompanyID, ConfigID)
) ENGINE=InnoDB;

INSERT INTO Configurations (ConfigKey, ConfigValue, SortOrder)
SELECT 'contents', 'Summary of Charges Bank Wise', 1
WHERE NOT EXISTS (
    SELECT 1 FROM Configurations
    WHERE ConfigKey = 'contents' AND ConfigValue = 'Summary of Charges Bank Wise'
);

INSERT INTO Configurations (ConfigKey, ConfigValue, SortOrder)
SELECT 'contents', 'Summary of Charges Security Wise', 2
WHERE NOT EXISTS (
    SELECT 1 FROM Configurations
    WHERE ConfigKey = 'contents' AND ConfigValue = 'Summary of Charges Security Wise'
);

INSERT INTO Configurations (ConfigKey, ConfigValue, SortOrder)
SELECT 'contents', 'Summary of Charges Date Wise', 3
WHERE NOT EXISTS (
    SELECT 1 FROM Configurations
    WHERE ConfigKey = 'contents' AND ConfigValue = 'Summary of Charges Date Wise'
);
