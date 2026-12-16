/*M!999999\- enable the sandbox mode */ 

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
DROP TABLE IF EXISTS `qf_access`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `qf_access` (
  `access_id` int(11) NOT NULL AUTO_INCREMENT,
  `access_admin` int(11) NOT NULL DEFAULT 0 COMMENT '用户ID',
  `access_token` varchar(255) NOT NULL DEFAULT '' COMMENT 'AccessToken',
  `access_plat` varchar(255) NOT NULL DEFAULT 'all' COMMENT '登录平台',
  `access_ip` varchar(255) NOT NULL DEFAULT '' COMMENT 'IP',
  `access_status` int(11) NOT NULL DEFAULT 0 COMMENT '状态',
  `access_createtime` int(11) NOT NULL DEFAULT 0 COMMENT '创建时间',
  `access_updatetime` int(11) NOT NULL DEFAULT 0 COMMENT '修改时间',
  PRIMARY KEY (`access_id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC COMMENT='授权信息表';
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `qf_admin`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `qf_admin` (
  `admin_id` int(11) NOT NULL AUTO_INCREMENT COMMENT 'UID',
  `admin_account` varchar(64) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL COMMENT '帐号',
  `admin_password` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL COMMENT '密码',
  `admin_salt` varchar(4) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL DEFAULT '' COMMENT '密码盐',
  `admin_name` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL COMMENT '用户昵称',
  `admin_idcard` varchar(18) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL DEFAULT '' COMMENT '身份证',
  `admin_truename` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL DEFAULT '' COMMENT '真实姓名',
  `admin_email` varchar(64) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL DEFAULT '' COMMENT '邮箱',
  `admin_money` decimal(9,2) NOT NULL DEFAULT 0.00 COMMENT '余额',
  `admin_group` int(11) NOT NULL DEFAULT 0 COMMENT '用户组',
  `admin_ipreg` varchar(255) NOT NULL COMMENT '注册IP',
  `admin_status` int(11) NOT NULL DEFAULT 0 COMMENT '1被禁用',
  `admin_createtime` int(11) NOT NULL DEFAULT 0 COMMENT '创建时间',
  `admin_updatetime` int(11) NOT NULL DEFAULT 0 COMMENT '修改时间',
  PRIMARY KEY (`admin_id`) USING BTREE,
  KEY `admin_group` (`admin_group`) USING BTREE,
  KEY `admin_name` (`admin_name`) USING BTREE,
  KEY `admin_password` (`admin_password`) USING BTREE,
  KEY `admin_account` (`admin_account`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC COMMENT='用户表';
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `qf_api_list`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `qf_api_list` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT '主键ID',
  `name` varchar(100) NOT NULL COMMENT '线路名称',
  `type` varchar(20) NOT NULL DEFAULT 'api' COMMENT '接口类型：api（接口）、html（网页）、tg（TG频道）',
  `pantype` tinyint(1) NOT NULL DEFAULT 0 COMMENT '0 夸克  2百度',
  `url` varchar(255) DEFAULT NULL COMMENT '请求地址或入口URL',
  `method` varchar(10) DEFAULT 'GET' COMMENT '请求方式：GET/POST，仅用于api/html类型',
  `fixed_params` text DEFAULT NULL COMMENT '固定请求参数（JSON格式）',
  `headers` text DEFAULT NULL COMMENT '请求头信息（JSON格式）',
  `field_map` text DEFAULT NULL COMMENT '返回字段映射（JSON格式）',
  `count` int(11) DEFAULT 0 COMMENT '最多取多少个资源',
  `html_item` varchar(255) DEFAULT NULL,
  `html_title` varchar(255) DEFAULT NULL,
  `html_url` varchar(255) DEFAULT NULL,
  `html_type` tinyint(4) DEFAULT 0,
  `html_url2` varchar(255) DEFAULT NULL,
  `weight` int(11) DEFAULT 0 COMMENT '权重，数值越大优先级越高',
  `status` tinyint(1) DEFAULT 1 COMMENT '是否启用：1启用，0禁用',
  `create_time` int(11) NOT NULL DEFAULT 0 COMMENT '创建时间',
  `update_time` int(11) NOT NULL DEFAULT 0 COMMENT '更新时间',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='多线路接口配置表';
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `qf_attach`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `qf_attach` (
  `attach_id` int(11) NOT NULL AUTO_INCREMENT,
  `attach_name` varchar(255) DEFAULT NULL COMMENT '文件名',
  `attach_path` varchar(255) NOT NULL DEFAULT '' COMMENT '路径',
  `attach_type` varchar(255) NOT NULL DEFAULT '' COMMENT '类型',
  `attach_size` int(11) NOT NULL DEFAULT 0 COMMENT '大小',
  `attach_admin` int(11) NOT NULL DEFAULT 0 COMMENT '用户',
  `attach_status` int(11) NOT NULL DEFAULT 0 COMMENT '状态',
  `attach_createtime` int(11) NOT NULL DEFAULT 0 COMMENT '创建时间',
  `attach_updatetime` int(11) NOT NULL DEFAULT 0 COMMENT '修改时间',
  PRIMARY KEY (`attach_id`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC COMMENT='附件表';
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `qf_auth`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `qf_auth` (
  `auth_id` bigint(20) NOT NULL AUTO_INCREMENT COMMENT '权限ID',
  `auth_group` int(11) NOT NULL DEFAULT 0 COMMENT '权限管理组',
  `auth_node` int(11) NOT NULL DEFAULT 0 COMMENT '功能ID',
  `auth_status` int(11) NOT NULL DEFAULT 0 COMMENT '1被禁用',
  `auth_createtime` int(11) NOT NULL DEFAULT 0 COMMENT '创建时间',
  `auth_updatetime` int(11) NOT NULL DEFAULT 0 COMMENT '修改时间',
  PRIMARY KEY (`auth_id`) USING BTREE,
  KEY `role_group` (`auth_group`) USING BTREE,
  KEY `role_auth` (`auth_node`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC COMMENT='权限表';
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `qf_conf`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `qf_conf` (
  `conf_id` int(11) NOT NULL AUTO_INCREMENT,
  `conf_key` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL DEFAULT '' COMMENT '参数名',
  `conf_value` text CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci DEFAULT NULL COMMENT '参数值',
  `conf_title` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci DEFAULT '' COMMENT '参数名称',
  `conf_desc` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci DEFAULT '' COMMENT '参数描述',
  `conf_int` int(11) NOT NULL DEFAULT 0 COMMENT '参数到期',
  `conf_spec` int(11) NOT NULL DEFAULT 0 COMMENT '文本类型',
  `conf_content` varchar(255) DEFAULT NULL COMMENT '单选多选等文本类型的数据集',
  `conf_type` int(11) NOT NULL DEFAULT 0 COMMENT '配置分类 ',
  `conf_status` int(11) NOT NULL DEFAULT 0 COMMENT '显示隐藏 0是隐藏',
  `conf_sort` int(11) NOT NULL DEFAULT 0 COMMENT '排序',
  `conf_system` int(11) NOT NULL DEFAULT 0 COMMENT '1为系统参数，请勿删除',
  `conf_createtime` int(11) NOT NULL DEFAULT 0,
  `conf_updatetime` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`conf_id`) USING BTREE,
  KEY `conf_key` (`conf_key`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=71 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC COMMENT='配置表';
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `qf_days`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `qf_days` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `fid` varchar(255) DEFAULT '',
  `time` varchar(50) DEFAULT '',
  PRIMARY KEY (`id`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `qf_feedback`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `qf_feedback` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `content` varchar(255) DEFAULT NULL,
  `create_time` int(11) NOT NULL DEFAULT 0,
  `update_time` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`) USING BTREE
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `qf_group`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `qf_group` (
  `group_id` int(11) NOT NULL AUTO_INCREMENT,
  `group_name` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL COMMENT '管理组名称',
  `group_desc` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL DEFAULT '' COMMENT '管理组描述',
  `group_status` int(11) NOT NULL DEFAULT 0 COMMENT '1被禁用',
  `group_createtime` int(11) NOT NULL DEFAULT 0 COMMENT '创建时间',
  `group_updatetime` int(11) NOT NULL DEFAULT 0 COMMENT '修改时间',
  PRIMARY KEY (`group_id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC COMMENT='管理组表';
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `qf_log`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `qf_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) DEFAULT NULL,
  `ip` varchar(255) DEFAULT NULL,
  `domain` varchar(255) DEFAULT NULL,
  `update_time` int(11) NOT NULL DEFAULT 0,
  `create_time` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `qf_node`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `qf_node` (
  `node_id` int(11) NOT NULL AUTO_INCREMENT COMMENT '功能ID',
  `node_title` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL COMMENT '功能名称',
  `node_desc` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL DEFAULT '' COMMENT '功能描述',
  `node_module` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL DEFAULT 'api' COMMENT '模块',
  `node_controller` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL COMMENT '控制器',
  `node_action` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL COMMENT '方法',
  `node_pid` int(11) NOT NULL DEFAULT 0 COMMENT '父ID',
  `node_order` int(11) NOT NULL DEFAULT 0 COMMENT '排序ID',
  `node_show` int(11) NOT NULL DEFAULT 1 COMMENT '1显示到菜单',
  `node_icon` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL DEFAULT '' COMMENT '图标',
  `node_extend` text CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci DEFAULT NULL COMMENT '扩展数据',
  `node_status` int(11) NOT NULL DEFAULT 0 COMMENT '1被禁用',
  `node_createtime` int(11) NOT NULL DEFAULT 0 COMMENT '创建时间',
  `node_updatetime` int(11) NOT NULL DEFAULT 0 COMMENT '修改时间',
  PRIMARY KEY (`node_id`) USING BTREE,
  KEY `auth_pid` (`node_pid`) USING BTREE,
  KEY `node_module` (`node_module`) USING BTREE,
  KEY `node_controller` (`node_controller`) USING BTREE,
  KEY `node_action` (`node_action`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=120 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC COMMENT='功能节点表';
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `qf_source`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `qf_source` (
  `source_id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL DEFAULT '' COMMENT '资源名称',
  `url` varchar(255) NOT NULL DEFAULT '' COMMENT '资源地址',
  `description` varchar(255) NOT NULL DEFAULT '' COMMENT '目前用于副标题 搜索',
  `content` text DEFAULT NULL COMMENT '内容',
  `page_views` int(11) NOT NULL DEFAULT 0 COMMENT '浏览量',
  `is_time` int(11) NOT NULL DEFAULT 0 COMMENT '0正常 1临时文件',
  `is_user` tinyint(3) NOT NULL DEFAULT 0 COMMENT '状态 0=后台添加 1=用户添加',
  `fid` varchar(255) DEFAULT NULL COMMENT '夸克标识',
  `is_type` int(11) NOT NULL DEFAULT 0 COMMENT '0夸克网盘 1阿里网盘 2百度网盘 3UC网盘 4迅雷网盘',
  `code` varchar(50) DEFAULT NULL COMMENT '提取码',
  `source_category_id` int(11) NOT NULL DEFAULT 0 COMMENT '分类ID',
  `vod_content` varchar(255) NOT NULL DEFAULT '' COMMENT '资源介绍',
  `vod_pic` varchar(255) NOT NULL DEFAULT '' COMMENT '资源图片',
  `status` tinyint(3) NOT NULL DEFAULT 1 COMMENT '状态 0=禁用 1=启用',
  `is_delete` tinyint(3) NOT NULL DEFAULT 0 COMMENT '是否删除 0=正常 1=软删除',
  `create_time` int(11) NOT NULL DEFAULT 0 COMMENT '创建时间',
  `update_time` int(11) NOT NULL DEFAULT 0 COMMENT '修改时间',
  PRIMARY KEY (`source_id`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC COMMENT='会议管理表';
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `qf_source_category`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `qf_source_category` (
  `source_category_id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL DEFAULT '' COMMENT '分类名称',
  `image` varchar(255) DEFAULT NULL,
  `sort` int(11) NOT NULL DEFAULT 0 COMMENT '排序',
  `status` int(11) NOT NULL DEFAULT 0 COMMENT '状态',
  `is_sys` int(11) NOT NULL DEFAULT 0 COMMENT '1时不能删除',
  `is_update` int(11) NOT NULL DEFAULT 1 COMMENT '0不更新 1更新',
  `is_type` int(11) NOT NULL DEFAULT 0 COMMENT '0网络, 1本地',
  `create_time` int(11) NOT NULL DEFAULT 0 COMMENT '创建时间',
  `update_time` int(11) NOT NULL DEFAULT 0 COMMENT '修改时间',
  PRIMARY KEY (`source_category_id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC COMMENT='文章分类表';
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `qf_source_log`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `qf_source_log` (
  `source_log_id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL DEFAULT '' COMMENT '转存任务名称',
  `total_num` int(11) NOT NULL DEFAULT 0 COMMENT '转存总数',
  `new_num` int(11) NOT NULL DEFAULT 0 COMMENT '新增数',
  `update_num` int(11) NOT NULL DEFAULT 0 COMMENT '更新数(更新资源地址)',
  `skip_num` int(11) NOT NULL DEFAULT 0 COMMENT '重复跳过数',
  `fail_num` int(11) NOT NULL DEFAULT 0 COMMENT '失败数',
  `fail_dec` varchar(255) DEFAULT NULL COMMENT '失败原因',
  `create_time` int(11) NOT NULL DEFAULT 0 COMMENT '创建时间',
  `update_time` int(11) NOT NULL DEFAULT 0 COMMENT '修改时间',
  `end_time` int(11) NOT NULL DEFAULT 0 COMMENT '结束时间',
  PRIMARY KEY (`source_log_id`) USING BTREE
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `qf_token`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `qf_token` (
  `token_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL DEFAULT 0 COMMENT '用户ID',
  `token` varchar(255) NOT NULL DEFAULT '' COMMENT 'AccessToken',
  `token_expires` int(11) NOT NULL DEFAULT 0 COMMENT '授权码过期时间',
  `platform` varchar(255) NOT NULL DEFAULT 'all' COMMENT '来源终端',
  `ip` varchar(255) NOT NULL DEFAULT '' COMMENT '登录IP',
  `create_time` int(11) NOT NULL DEFAULT 0 COMMENT '登录时间',
  PRIMARY KEY (`token_id`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC COMMENT='授权信息表';
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `qf_user`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `qf_user` (
  `user_id` int(11) NOT NULL AUTO_INCREMENT COMMENT 'UID',
  `openid` varchar(255) NOT NULL DEFAULT '' COMMENT '微信openid',
  `nickname` varchar(255) NOT NULL DEFAULT '' COMMENT '用户昵称',
  `head_pic` varchar(512) NOT NULL DEFAULT '' COMMENT '头像',
  `sex` tinyint(1) NOT NULL DEFAULT 0 COMMENT '0=保密 1=男 2=女',
  `status` tinyint(1) NOT NULL DEFAULT 1 COMMENT '0=禁用 1=启用',
  `create_time` int(11) NOT NULL DEFAULT 0 COMMENT '创建时间',
  `update_time` int(11) NOT NULL DEFAULT 0 COMMENT '修改时间',
  PRIMARY KEY (`user_id`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC COMMENT='微信用户表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

