-- Nova Admin Schema (MVP + CMS + Dashboard)
-- MySQL 8+ / utf8mb4

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS `nova_admin` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `nova_admin`;

DROP TABLE IF EXISTS `cms_notice_read`;
DROP TABLE IF EXISTS `cms_notice`;
DROP TABLE IF EXISTS `cms_article`;
DROP TABLE IF EXISTS `cms_article_category`;
DROP TABLE IF EXISTS `cms_media`;
DROP TABLE IF EXISTS `sys_user_role`;
DROP TABLE IF EXISTS `sys_role_menu`;
DROP TABLE IF EXISTS `sys_oper_log`;
DROP TABLE IF EXISTS `sys_login_log`;
DROP TABLE IF EXISTS `sys_dict_data`;
DROP TABLE IF EXISTS `sys_dict_type`;
DROP TABLE IF EXISTS `sys_config`;
DROP TABLE IF EXISTS `sys_menu`;
DROP TABLE IF EXISTS `sys_role`;
DROP TABLE IF EXISTS `sys_user`;

CREATE TABLE `sys_user` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `username` varchar(64) NOT NULL COMMENT '登录账号',
  `password` varchar(255) NOT NULL COMMENT '密码哈希',
  `nickname` varchar(64) NOT NULL DEFAULT '' COMMENT '昵称',
  `avatar` varchar(255) NOT NULL DEFAULT '' COMMENT '头像',
  `email` varchar(128) NOT NULL DEFAULT '' COMMENT '邮箱',
  `mobile` varchar(32) NOT NULL DEFAULT '' COMMENT '手机号',
  `sex` tinyint NOT NULL DEFAULT 0 COMMENT '0未知 1男 2女',
  `status` tinyint NOT NULL DEFAULT 1 COMMENT '1启用 0禁用',
  `remark` varchar(255) NOT NULL DEFAULT '',
  `login_ip` varchar(64) NOT NULL DEFAULT '',
  `login_time` datetime DEFAULT NULL,
  `create_time` datetime DEFAULT NULL,
  `update_time` datetime DEFAULT NULL,
  `delete_time` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='系统用户';

CREATE TABLE `sys_role` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(64) NOT NULL COMMENT '角色名称',
  `code` varchar(64) NOT NULL COMMENT '角色标识',
  `sort` int NOT NULL DEFAULT 0,
  `status` tinyint NOT NULL DEFAULT 1,
  `remark` varchar(255) NOT NULL DEFAULT '',
  `create_time` datetime DEFAULT NULL,
  `update_time` datetime DEFAULT NULL,
  `delete_time` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='角色';

CREATE TABLE `sys_menu` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `parent_id` bigint unsigned NOT NULL DEFAULT 0,
  `type` tinyint NOT NULL DEFAULT 1 COMMENT '1目录 2菜单 3按钮',
  `name` varchar(64) NOT NULL DEFAULT '' COMMENT '路由名称',
  `title` varchar(64) NOT NULL COMMENT '标题',
  `path` varchar(128) NOT NULL DEFAULT '' COMMENT '路由路径',
  `component` varchar(128) NOT NULL DEFAULT '' COMMENT '前端组件',
  `perms` varchar(128) NOT NULL DEFAULT '' COMMENT '权限标识',
  `icon` varchar(64) NOT NULL DEFAULT '',
  `sort` int NOT NULL DEFAULT 0,
  `visible` tinyint NOT NULL DEFAULT 1 COMMENT '是否侧栏显示',
  `status` tinyint NOT NULL DEFAULT 1,
  `create_time` datetime DEFAULT NULL,
  `update_time` datetime DEFAULT NULL,
  `delete_time` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_parent` (`parent_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='菜单权限';

CREATE TABLE `sys_user_role` (
  `user_id` bigint unsigned NOT NULL,
  `role_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`user_id`,`role_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='用户角色';

CREATE TABLE `sys_role_menu` (
  `role_id` bigint unsigned NOT NULL,
  `menu_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`role_id`,`menu_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='角色菜单';

CREATE TABLE `sys_dict_type` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(64) NOT NULL COMMENT '字典名称',
  `type` varchar(64) NOT NULL COMMENT '字典类型',
  `status` tinyint NOT NULL DEFAULT 1,
  `remark` varchar(255) NOT NULL DEFAULT '',
  `create_time` datetime DEFAULT NULL,
  `update_time` datetime DEFAULT NULL,
  `delete_time` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_type` (`type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='字典类型';

CREATE TABLE `sys_dict_data` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `dict_type` varchar(64) NOT NULL,
  `label` varchar(128) NOT NULL,
  `value` varchar(128) NOT NULL,
  `sort` int NOT NULL DEFAULT 0,
  `status` tinyint NOT NULL DEFAULT 1,
  `css_class` varchar(64) NOT NULL DEFAULT '',
  `remark` varchar(255) NOT NULL DEFAULT '',
  `create_time` datetime DEFAULT NULL,
  `update_time` datetime DEFAULT NULL,
  `delete_time` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_type` (`dict_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='字典数据';

CREATE TABLE `sys_config` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(64) NOT NULL COMMENT '参数名称',
  `config_key` varchar(128) NOT NULL COMMENT '参数键名',
  `config_value` text COMMENT '参数键值',
  `type` varchar(32) NOT NULL DEFAULT 'string' COMMENT 'string/number/boolean/json',
  `remark` varchar(255) NOT NULL DEFAULT '',
  `create_time` datetime DEFAULT NULL,
  `update_time` datetime DEFAULT NULL,
  `delete_time` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_config_key` (`config_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='系统参数';

CREATE TABLE `sys_login_log` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `username` varchar(64) NOT NULL DEFAULT '',
  `ip` varchar(64) NOT NULL DEFAULT '',
  `location` varchar(128) NOT NULL DEFAULT '',
  `browser` varchar(128) NOT NULL DEFAULT '',
  `os` varchar(128) NOT NULL DEFAULT '',
  `status` tinyint NOT NULL DEFAULT 1 COMMENT '1成功 0失败',
  `msg` varchar(255) NOT NULL DEFAULT '',
  `create_time` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_username` (`username`),
  KEY `idx_create_time` (`create_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='登录日志';

CREATE TABLE `sys_oper_log` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(128) NOT NULL DEFAULT '' COMMENT '模块标题',
  `method` varchar(16) NOT NULL DEFAULT '',
  `request_url` varchar(255) NOT NULL DEFAULT '',
  `oper_name` varchar(64) NOT NULL DEFAULT '',
  `oper_ip` varchar(64) NOT NULL DEFAULT '',
  `oper_param` text,
  `json_result` text,
  `status` tinyint NOT NULL DEFAULT 1,
  `error_msg` varchar(1000) NOT NULL DEFAULT '',
  `cost_time` int NOT NULL DEFAULT 0 COMMENT '毫秒',
  `create_time` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_oper_name` (`oper_name`),
  KEY `idx_create_time` (`create_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='操作日志';

CREATE TABLE `cms_notice` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(200) NOT NULL COMMENT '标题',
  `content` mediumtext COMMENT '内容',
  `type` varchar(32) NOT NULL DEFAULT 'system' COMMENT '类型 system/activity',
  `is_top` tinyint NOT NULL DEFAULT 0 COMMENT '是否置顶',
  `status` tinyint NOT NULL DEFAULT 1 COMMENT '1发布 0下架',
  `publish_scope` varchar(32) NOT NULL DEFAULT 'all' COMMENT 'all/role',
  `start_time` datetime DEFAULT NULL COMMENT '生效时间',
  `end_time` datetime DEFAULT NULL COMMENT '失效时间',
  `create_by` varchar(64) NOT NULL DEFAULT '',
  `create_time` datetime DEFAULT NULL,
  `update_time` datetime DEFAULT NULL,
  `delete_time` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_status` (`status`),
  KEY `idx_top` (`is_top`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='系统公告';

CREATE TABLE `cms_notice_read` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `notice_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `read_time` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_notice_user` (`notice_id`,`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='公告已读';

CREATE TABLE `cms_article_category` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `parent_id` bigint unsigned NOT NULL DEFAULT 0,
  `name` varchar(64) NOT NULL,
  `sort` int NOT NULL DEFAULT 0,
  `status` tinyint NOT NULL DEFAULT 1,
  `remark` varchar(255) NOT NULL DEFAULT '',
  `create_time` datetime DEFAULT NULL,
  `update_time` datetime DEFAULT NULL,
  `delete_time` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='文章分类';

CREATE TABLE `cms_article` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `category_id` bigint unsigned NOT NULL DEFAULT 0,
  `title` varchar(200) NOT NULL,
  `summary` varchar(500) NOT NULL DEFAULT '',
  `cover` varchar(255) NOT NULL DEFAULT '',
  `content` mediumtext,
  `author` varchar(64) NOT NULL DEFAULT '',
  `sort` int NOT NULL DEFAULT 0,
  `status` tinyint NOT NULL DEFAULT 0 COMMENT '0下架 1上架',
  `view_count` int NOT NULL DEFAULT 0,
  `create_by` varchar(64) NOT NULL DEFAULT '',
  `create_time` datetime DEFAULT NULL,
  `update_time` datetime DEFAULT NULL,
  `delete_time` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_category` (`category_id`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='资讯文章';

CREATE TABLE `cms_media` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL COMMENT '原始文件名',
  `path` varchar(500) NOT NULL COMMENT '相对路径',
  `url` varchar(500) NOT NULL COMMENT '访问地址',
  `mime` varchar(128) NOT NULL DEFAULT '',
  `ext` varchar(32) NOT NULL DEFAULT '',
  `size` bigint unsigned NOT NULL DEFAULT 0 COMMENT '字节',
  `storage` varchar(32) NOT NULL DEFAULT 'local',
  `cate` varchar(32) NOT NULL DEFAULT 'file' COMMENT 'image/file/video',
  `create_by` varchar(64) NOT NULL DEFAULT '',
  `create_time` datetime DEFAULT NULL,
  `update_time` datetime DEFAULT NULL,
  `delete_time` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_cate` (`cate`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='素材资源';

-- password: admin123
INSERT INTO `sys_user` (`id`,`username`,`password`,`nickname`,`avatar`,`email`,`mobile`,`sex`,`status`,`remark`,`create_time`,`update_time`) VALUES
(1,'admin','$2y$12$PpFSHIsh5zNgtuB2FIRzNu4v4pjKlPpZsDFmRN9B3Tn2WTBOPPRna','超级管理员','','admin@nova.local','',1,1,'内置超级管理员',NOW(),NOW());

INSERT INTO `sys_role` (`id`,`name`,`code`,`sort`,`status`,`remark`,`create_time`,`update_time`) VALUES
(1,'超级管理员','admin',1,1,'拥有全部权限',NOW(),NOW()),
(2,'普通角色','common',2,1,'基础权限示例',NOW(),NOW());

INSERT INTO `sys_user_role` (`user_id`,`role_id`) VALUES (1,1);

-- 菜单
INSERT INTO `sys_menu` (`id`,`parent_id`,`type`,`name`,`title`,`path`,`component`,`perms`,`icon`,`sort`,`visible`,`status`,`create_time`,`update_time`) VALUES
(1,0,1,'Dashboard','首页','/dashboard','','','Odometer',1,1,1,NOW(),NOW()),
(2,1,2,'DashboardIndex','工作台','index','dashboard/index','','',1,1,1,NOW(),NOW()),
(3,1,2,'DashboardReport','业务报表','report','dashboard/report','dashboard:report:list','DataAnalysis',2,1,1,NOW(),NOW()),
(4,3,3,'','报表查询','','','dashboard:report:query','',1,1,1,NOW(),NOW()),
(5,3,3,'','报表导出','','','dashboard:report:export','',2,1,1,NOW(),NOW()),
(6,2,3,'','仪表盘数据','','','dashboard:stats:query','',1,1,1,NOW(),NOW()),

(10,0,1,'System','系统管理','/system','','','Setting',10,1,1,NOW(),NOW()),
(11,10,2,'SystemUser','用户管理','user','system/user/index','system:user:list','User',1,1,1,NOW(),NOW()),
(12,11,3,'','用户查询','','','system:user:query','',1,1,1,NOW(),NOW()),
(13,11,3,'','用户新增','','','system:user:add','',2,1,1,NOW(),NOW()),
(14,11,3,'','用户修改','','','system:user:edit','',3,1,1,NOW(),NOW()),
(15,11,3,'','用户删除','','','system:user:remove','',4,1,1,NOW(),NOW()),
(16,11,3,'','重置密码','','','system:user:resetPwd','',5,1,1,NOW(),NOW()),

(21,10,2,'SystemRole','角色管理','role','system/role/index','system:role:list','UserFilled',2,1,1,NOW(),NOW()),
(22,21,3,'','角色查询','','','system:role:query','',1,1,1,NOW(),NOW()),
(23,21,3,'','角色新增','','','system:role:add','',2,1,1,NOW(),NOW()),
(24,21,3,'','角色修改','','','system:role:edit','',3,1,1,NOW(),NOW()),
(25,21,3,'','角色删除','','','system:role:remove','',4,1,1,NOW(),NOW()),

(31,10,2,'SystemMenu','菜单管理','menu','system/menu/index','system:menu:list','Menu',3,1,1,NOW(),NOW()),
(32,31,3,'','菜单查询','','','system:menu:query','',1,1,1,NOW(),NOW()),
(33,31,3,'','菜单新增','','','system:menu:add','',2,1,1,NOW(),NOW()),
(34,31,3,'','菜单修改','','','system:menu:edit','',3,1,1,NOW(),NOW()),
(35,31,3,'','菜单删除','','','system:menu:remove','',4,1,1,NOW(),NOW()),

(41,10,2,'SystemDict','字典管理','dict','system/dict/index','system:dict:list','Collection',4,1,1,NOW(),NOW()),
(42,41,3,'','字典查询','','','system:dict:query','',1,1,1,NOW(),NOW()),
(43,41,3,'','字典新增','','','system:dict:add','',2,1,1,NOW(),NOW()),
(44,41,3,'','字典修改','','','system:dict:edit','',3,1,1,NOW(),NOW()),
(45,41,3,'','字典删除','','','system:dict:remove','',4,1,1,NOW(),NOW()),

(51,10,2,'SystemConfig','参数设置','config','system/config/index','system:config:list','Tools',5,1,1,NOW(),NOW()),
(52,51,3,'','参数查询','','','system:config:query','',1,1,1,NOW(),NOW()),
(53,51,3,'','参数新增','','','system:config:add','',2,1,1,NOW(),NOW()),
(54,51,3,'','参数修改','','','system:config:edit','',3,1,1,NOW(),NOW()),
(55,51,3,'','参数删除','','','system:config:remove','',4,1,1,NOW(),NOW()),

(60,0,1,'Monitor','日志监控','/monitor','','','Monitor',20,1,1,NOW(),NOW()),
(61,60,2,'MonitorLogin','登录日志','login-log','monitor/login-log/index','monitor:login:list','Document',1,1,1,NOW(),NOW()),
(62,60,2,'MonitorOper','操作日志','oper-log','monitor/oper-log/index','monitor:oper:list','Tickets',2,1,1,NOW(),NOW()),

(90,0,2,'Profile','个人中心','/profile','profile/index','','User',99,0,1,NOW(),NOW()),

(100,0,1,'Cms','内容管理','/cms','','','Reading',15,1,1,NOW(),NOW()),
(101,100,2,'CmsNotice','公告通知','notice','cms/notice/index','cms:notice:list','Bell',1,1,1,NOW(),NOW()),
(102,101,3,'','公告查询','','','cms:notice:query','',1,1,1,NOW(),NOW()),
(103,101,3,'','公告新增','','','cms:notice:add','',2,1,1,NOW(),NOW()),
(104,101,3,'','公告修改','','','cms:notice:edit','',3,1,1,NOW(),NOW()),
(105,101,3,'','公告删除','','','cms:notice:remove','',4,1,1,NOW(),NOW()),

(111,100,2,'CmsArticle','资讯文章','article','cms/article/index','cms:article:list','Document',2,1,1,NOW(),NOW()),
(112,111,3,'','文章查询','','','cms:article:query','',1,1,1,NOW(),NOW()),
(113,111,3,'','文章新增','','','cms:article:add','',2,1,1,NOW(),NOW()),
(114,111,3,'','文章修改','','','cms:article:edit','',3,1,1,NOW(),NOW()),
(115,111,3,'','文章删除','','','cms:article:remove','',4,1,1,NOW(),NOW()),

(121,100,2,'CmsCategory','文章分类','category','cms/category/index','cms:category:list','Folder',3,1,1,NOW(),NOW()),
(122,121,3,'','分类查询','','','cms:category:query','',1,1,1,NOW(),NOW()),
(123,121,3,'','分类新增','','','cms:category:add','',2,1,1,NOW(),NOW()),
(124,121,3,'','分类修改','','','cms:category:edit','',3,1,1,NOW(),NOW()),
(125,121,3,'','分类删除','','','cms:category:remove','',4,1,1,NOW(),NOW()),

(131,100,2,'CmsMedia','素材资源','media','cms/media/index','cms:media:list','Picture',4,1,1,NOW(),NOW()),
(132,131,3,'','素材查询','','','cms:media:query','',1,1,1,NOW(),NOW()),
(133,131,3,'','素材上传','','','cms:media:upload','',2,1,1,NOW(),NOW()),
(134,131,3,'','素材删除','','','cms:media:remove','',3,1,1,NOW(),NOW());

-- 超管拥有全部菜单
INSERT INTO `sys_role_menu` (`role_id`,`menu_id`)
SELECT 1, id FROM `sys_menu`;

-- 普通角色示例权限
INSERT INTO `sys_role_menu` (`role_id`,`menu_id`) VALUES
(2,1),(2,2),(2,3),(2,4),(2,6),(2,90),(2,10),(2,11),(2,12),(2,41),(2,42);

INSERT INTO `sys_dict_type` (`id`,`name`,`type`,`status`,`remark`,`create_time`,`update_time`) VALUES
(1,'系统状态','sys_normal_disable',1,'启用/禁用',NOW(),NOW()),
(2,'用户性别','sys_user_sex',1,'用户性别列表',NOW(),NOW()),
(3,'菜单类型','sys_menu_type',1,'目录/菜单/按钮',NOW(),NOW());

INSERT INTO `sys_dict_data` (`dict_type`,`label`,`value`,`sort`,`status`,`css_class`,`create_time`,`update_time`) VALUES
('sys_normal_disable','启用','1',1,1,'success',NOW(),NOW()),
('sys_normal_disable','禁用','0',2,1,'danger',NOW(),NOW()),
('sys_user_sex','未知','0',1,1,'',NOW(),NOW()),
('sys_user_sex','男','1',2,1,'',NOW(),NOW()),
('sys_user_sex','女','2',3,1,'',NOW(),NOW()),
('sys_menu_type','目录','1',1,1,'',NOW(),NOW()),
('sys_menu_type','菜单','2',2,1,'',NOW(),NOW()),
('sys_menu_type','按钮','3',3,1,'',NOW(),NOW());

INSERT INTO `sys_config` (`name`,`config_key`,`config_value`,`type`,`remark`,`create_time`,`update_time`) VALUES
('系统名称','sys.name','Nova Admin','string','后台显示名称',NOW(),NOW()),
('默认分页条数','sys.page.size','20','number','列表默认 pageSize',NOW(),NOW()),
('是否开启验证码','sys.captcha.enabled','true','boolean','登录是否校验验证码',NOW(),NOW()),
('初始密码','sys.user.initPassword','admin123','string','新建/重置用户默认密码',NOW(),NOW()),
('上传大小限制(MB)','sys.upload.maxSize','10','number','单位 MB，实际不超过 PHP upload_max_filesize',NOW(),NOW());

-- CMS 示例数据
INSERT INTO `cms_article_category` (`id`,`parent_id`,`name`,`sort`,`status`,`remark`,`create_time`,`update_time`) VALUES
(1,0,'产品动态',1,1,'',NOW(),NOW()),
(2,0,'公司新闻',2,1,'',NOW(),NOW());

INSERT INTO `cms_notice` (`title`,`content`,`type`,`is_top`,`status`,`publish_scope`,`start_time`,`create_by`,`create_time`,`update_time`) VALUES
('欢迎使用 Nova Admin','系统已启用内容管理与数据仪表盘模块，可在侧栏进入体验。','system',1,1,'all',NOW(),'admin',NOW(),NOW());

SET FOREIGN_KEY_CHECKS = 1;
