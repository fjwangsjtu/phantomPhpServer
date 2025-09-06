# Phantom App Server API 文档

## 基础信息

- **基础URL**: `http://your-domain.com/api`
- **认证方式**: Bearer Token (JWT)
- **数据格式**: JSON
- **字符编码**: UTF-8

## 通用响应格式

### 成功响应
```json
{
    "success": true,
    "message": "操作成功",
    "data": {}
}
```

### 错误响应
```json
{
    "success": false,
    "message": "错误信息",
    "code": 400
}
```

## 认证相关 API

### 1. 发送短信验证码
- **URL**: `POST /api/auth/send-sms`
- **描述**: 发送短信验证码到指定手机号
- **请求参数**:
```json
{
    "phone": "13800138000",
    "type": 1
}
```
- **参数说明**:
  - `phone`: 手机号（必填）
  - `type`: 类型（必填）1-注册 2-登录 3-找回密码

### 2. 验证短信验证码
- **URL**: `POST /api/auth/verify-sms`
- **描述**: 验证短信验证码
- **请求参数**:
```json
{
    "phone": "13800138000",
    "code": "123456",
    "type": 1
}
```

### 3. 用户注册
- **URL**: `POST /api/auth/register`
- **描述**: 用户注册
- **请求参数**:
```json
{
    "phone": "13800138000",
    "code": "123456",
    "nickname": "用户昵称"
}
```

### 4. 用户登录
- **URL**: `POST /api/auth/login`
- **描述**: 用户登录
- **请求参数**:
```json
{
    "phone": "13800138000",
    "code": "123456"
}
```

### 5. 刷新Token
- **URL**: `POST /api/auth/refresh`
- **描述**: 刷新JWT Token
- **请求头**: `Authorization: Bearer <token>`

### 6. 用户登出
- **URL**: `POST /api/auth/logout`
- **描述**: 用户登出
- **请求头**: `Authorization: Bearer <token>`

## AI角色相关 API

### 1. 获取AI角色列表
- **URL**: `GET /api/ai/characters`
- **描述**: 获取所有可用的AI角色
- **响应示例**:
```json
{
    "success": true,
    "data": [
        {
            "id": 1,
            "name": "小助手",
            "description": "一个友善的AI助手",
            "avatar": "https://example.com/avatar1.jpg",
            "personality": "友善、耐心、乐于助人",
            "background": "我是一个专业的AI助手",
            "model": "gpt-3.5-turbo",
            "temperature": 0.7,
            "max_tokens": 1000
        }
    ]
}
```

### 2. 获取AI角色详情
- **URL**: `GET /api/ai/characters/{id}`
- **描述**: 获取指定AI角色的详细信息

## 聊天相关 API

### 1. 发送消息
- **URL**: `POST /api/chat/send`
- **描述**: 向AI角色发送消息
- **请求头**: `Authorization: Bearer <token>`
- **请求参数**:
```json
{
    "character_id": 1,
    "message": "你好，请介绍一下自己",
    "session_id": 0
}
```
- **参数说明**:
  - `character_id`: AI角色ID（必填）
  - `message`: 消息内容（必填）
  - `session_id`: 会话ID（可选，0表示创建新会话）

### 2. 获取聊天历史
- **URL**: `GET /api/chat/history`
- **描述**: 获取用户的聊天会话列表
- **请求头**: `Authorization: Bearer <token>`
- **查询参数**:
  - `page`: 页码（默认1）
  - `limit`: 每页数量（默认20）
  - `character_id`: 角色ID（可选，筛选特定角色）

### 3. 获取会话详情
- **URL**: `GET /api/chat/history/{id}`
- **描述**: 获取指定会话的详细消息
- **请求头**: `Authorization: Bearer <token>`

## 用户信息相关 API

### 1. 获取用户资料
- **URL**: `GET /api/user/profile`
- **描述**: 获取当前用户资料
- **请求头**: `Authorization: Bearer <token>`

### 2. 更新用户资料
- **URL**: `PUT /api/user/profile`
- **描述**: 更新用户资料
- **请求头**: `Authorization: Bearer <token>`
- **请求参数**:
```json
{
    "nickname": "新昵称",
    "gender": 1,
    "birthday": "1990-01-01"
}
```

### 3. 上传头像
- **URL**: `POST /api/user/avatar`
- **描述**: 上传用户头像
- **请求头**: `Authorization: Bearer <token>`
- **请求类型**: `multipart/form-data`
- **参数**:
  - `avatar`: 头像文件（支持JPG、PNG、GIF，最大10MB）

## 健康检查

### 1. 服务状态检查
- **URL**: `GET /api/health`
- **描述**: 检查服务运行状态
- **响应示例**:
```json
{
    "status": "ok",
    "timestamp": 1640995200
}
```

## 错误码说明

| 错误码 | 说明 |
|--------|------|
| 200 | 成功 |
| 400 | 请求参数错误 |
| 401 | 未授权（需要登录） |
| 403 | 禁止访问 |
| 404 | 资源不存在 |
| 500 | 服务器内部错误 |

## 注意事项

1. 所有需要认证的API都需要在请求头中携带有效的JWT Token
2. 短信验证码有效期为5分钟
3. JWT Token有效期为7天
4. 文件上传大小限制为10MB
5. 支持跨域请求（CORS）
