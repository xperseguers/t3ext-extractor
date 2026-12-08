#
# Table structure for table 'sys_file_metadata'
#
CREATE TABLE sys_file_metadata (
  copyright longtext,
  camera_make varchar(255) DEFAULT '' NOT NULL,
  camera_model varchar(255) DEFAULT '' NOT NULL,
  camera_lens varchar(255) DEFAULT '' NOT NULL,
  shutter_speed varchar(20) DEFAULT '' NOT NULL,
  focal_length float unsigned DEFAULT '0' NOT NULL,
  exposure_bias varchar(20) DEFAULT '' NOT NULL,
  white_balance_mode varchar(255) DEFAULT '' NOT NULL,
  iso_speed int(11) unsigned DEFAULT '0' NOT NULL,
  aperture float unsigned DEFAULT '0' NOT NULL,
  flash int(4) DEFAULT '0' NOT NULL,
  altitude int(11) DEFAULT '0' NOT NULL,
  content_credentials tinyint(1) unsigned DEFAULT '0' NOT NULL,
  content_credentials_source_type varchar(255) DEFAULT '' NOT NULL,
  content_credentials_generator varchar(255) DEFAULT '' NOT NULL,
  content_credentials_ai_generated tinyint(1) unsigned DEFAULT '0' NOT NULL
);
