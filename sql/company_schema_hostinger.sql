-- Velox company / charges schema (Hostinger)
USE `u627902364_Velox`;

CREATE TABLE IF NOT EXISTS Companies (
    CompanyID INT AUTO_INCREMENT PRIMARY KEY,
    RegistrationNo VARCHAR(30) NOT NULL UNIQUE,
    CompanyName VARCHAR(250) NOT NULL,
    RegisteredAddress VARCHAR(500) NOT NULL,
    Province VARCHAR(120) NULL,
    DateOfIncorporation DATE,
    NatureOfBusiness VARCHAR(250),
    TotalShares BIGINT,
    ParValue DECIMAL(18,2),
    AuthorizedCapital DECIMAL(18,2),
    SharesIssued BIGINT,
    PaidUpCapital DECIMAL(18,2),
    SharePaidUp DECIMAL(18,2),
    AuditorName VARCHAR(250),
    LegalAdvisor VARCHAR(250),
    CEO VARCHAR(250),
    CompanySecretary VARCHAR(250),
    LatestFormADate DATE,
    LatestForm29Date DATE,
    ChargeRemarks TEXT NULL,
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UpdatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS Banks (
    BankID INT AUTO_INCREMENT PRIMARY KEY,
    BankName VARCHAR(250) NOT NULL UNIQUE,
    Address VARCHAR(500),
    IsActive TINYINT(1) DEFAULT 1,
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS CompanyCharges (
    ChargeID INT AUTO_INCREMENT PRIMARY KEY,
    CompanyID INT NOT NULL,
    SrNo INT NOT NULL,
    RankingOfCharge VARCHAR(100),
    DescriptionOfInstrument VARCHAR(500),
    PropertyLocation VARCHAR(500),
    DateOfInstrument DATE,
    DateOfCertificate DATE,
    DescriptionOfSecurities TEXT,
    BankType ENUM('Single','Multiple'),
    BankName VARCHAR(250),
    Amount DECIMAL(18,2) NOT NULL,
    DateSatisfied DATE,
    Form VARCHAR(100),
    Remarks TEXT,
    RemarksForm17 TEXT,
    ParticularsOfProperty TEXT,
    PropertyCharges TEXT,
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT FK_CompanyCharges_Companies
        FOREIGN KEY (CompanyID)
        REFERENCES Companies(CompanyID)
        ON DELETE CASCADE
        ON UPDATE CASCADE,

    UNIQUE KEY UQ_CompanyCharge_SrNo (CompanyID, SrNo)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS ChargeBanks (
    ChargeBankID INT AUTO_INCREMENT PRIMARY KEY,
    ChargeID INT NOT NULL,
    BankID INT NOT NULL,

    CONSTRAINT FK_ChargeBanks_Charges
        FOREIGN KEY (ChargeID)
        REFERENCES CompanyCharges(ChargeID)
        ON DELETE CASCADE
        ON UPDATE CASCADE,

    CONSTRAINT FK_ChargeBanks_Banks
        FOREIGN KEY (BankID)
        REFERENCES Banks(BankID)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,

    UNIQUE KEY UQ_ChargeBank (ChargeID, BankID)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS CompanyDirectors (
    DirectorID INT AUTO_INCREMENT PRIMARY KEY,
    CompanyID INT NOT NULL,
    DirectorName VARCHAR(250) NOT NULL,
    Address VARCHAR(500),
    NoOfShares BIGINT DEFAULT 0,
    DirectorType VARCHAR(100),
    DateOfAppointment DATE,
    DateOfResignation DATE,
    CNICNumber VARCHAR(15),
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT FK_CompanyDirectors_Companies
        FOREIGN KEY (CompanyID)
        REFERENCES Companies(CompanyID)
        ON DELETE CASCADE
        ON UPDATE CASCADE,

    INDEX IDX_Director_Company (CompanyID)
) ENGINE=InnoDB;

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

CREATE TABLE IF NOT EXISTS CompanyBanks (
    CompanyBankID INT AUTO_INCREMENT PRIMARY KEY,
    CompanyID INT NOT NULL,
    BankID INT,
    ContactPerson VARCHAR(250),
    Address VARCHAR(500),
    Email VARCHAR(250),
    MobileNo VARCHAR(30),
    PTCLNo VARCHAR(30),
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT FK_CompanyBanks_Companies
        FOREIGN KEY (CompanyID)
        REFERENCES Companies(CompanyID)
        ON DELETE CASCADE
        ON UPDATE CASCADE,

    CONSTRAINT FK_CompanyBanks_Banks
        FOREIGN KEY (BankID)
        REFERENCES Banks(BankID)
        ON DELETE RESTRICT
        ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS Auditors (
    AuditorID INT AUTO_INCREMENT PRIMARY KEY,
    AuditorName VARCHAR(250) NOT NULL,
    Address VARCHAR(500),
    ContactPerson VARCHAR(250),
    Email VARCHAR(250),
    MobileNo VARCHAR(30),
    IsActive TINYINT(1) DEFAULT 1,
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS CompanyAuditors (
    CompanyAuditorID INT AUTO_INCREMENT PRIMARY KEY,
    CompanyID INT NOT NULL,
    AuditorID INT NOT NULL,
    AppointmentDate DATE,
    EndDate DATE,
    FinancialYear VARCHAR(20),
    Remarks TEXT,

    CONSTRAINT FK_CompanyAuditors_Companies
        FOREIGN KEY (CompanyID)
        REFERENCES Companies(CompanyID)
        ON DELETE CASCADE,

    CONSTRAINT FK_CompanyAuditors_Auditors
        FOREIGN KEY (AuditorID)
        REFERENCES Auditors(AuditorID)
        ON DELETE RESTRICT
) ENGINE=InnoDB;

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
