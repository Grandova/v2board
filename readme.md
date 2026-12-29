<img src="https://avatars.githubusercontent.com/u/56885001?s=200&v=4" alt="logo" width="130" height="130" align="right"/>

[![](https://img.shields.io/badge/TgChat-@UnOfficialV2board讨论-blue.svg)](https://t.me/unofficialV2board)

## 本分支支持的后端
 - [修改版V2bX](https://github.com/wyx2685/V2bX)
 - [v2node](https://github.com/wyx2685/v2node)
 - [Hitch](https://github.com/Grandova/Hitch)（独立 Lueur 节点）

## Lueur

已有面板只需执行 `database/update.sql` 中创建 `v2_server_lueur` 的语句，更新代码后清理路由缓存并重启常驻进程。新安装已包含该表。

在「节点管理」中点「+」选择「Lueur」，填写连接端口、服务端口和权限组。Hitch 需使用支持 `node_type=lueur` 的版本，面板类型选择 `xiaov2board`，节点配置示例为 `nodes=lueur:1`。

启用 PHP sodium 和 OpenSSL，在面板的 `.env` 中设置 `MERAKI_SUBSCRIPTION_PASSWORD`，与部署的 Meraki 客户端订阅口令保持一致，并刷新配置缓存。未配置口令时拒绝下发。客户端使用共享口令，请仅通过 HTTPS 分发订阅，妥善保管订阅链接和响应内容。

Meraki 可直接导入用户的 HTTPS 订阅链接。如需单独获取 Lueur 加密订阅，在原链接后加 `&flag=lueur`，例如 `https://example.com/api/v1/client/subscribe?token=<用户订阅令牌>&flag=lueur`。仅下发该用户权限组内已显示的节点，当前仅启用 TCP。

## 原版迁移步骤

按以下步骤进行面板代码文件迁移：

    git remote set-url origin https://github.com/wyx2685/v2board  
    git checkout master  
    ./update.sh  


按以下步骤配置缓存驱动为redis，然后刷新设置缓存，重启队列:

    sed -i 's/^CACHE_DRIVER=.*/CACHE_DRIVER=redis/' .env
    php artisan config:clear
    php artisan config:cache
    php artisan horizon:terminate

最后进入后台重新保存主题： 主题配置-选择default主题-主题设置-确定保存

# **V2Board**

- PHP7.3+
- Composer
- MySQL5.5+
- Redis
- Laravel

## Document
[Click](https://v2board.com)

## Sponsors
Thanks to the open source project license provided by [Jetbrains](https://www.jetbrains.com/)

## Community
🔔Telegram Group: [@unofficialV2board](https://t.me/unofficialV2board)  

## How to Feedback
Follow the template in the issue to submit your question correctly, and we will have someone follow up with you.
