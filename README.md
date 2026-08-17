# MikroTik Hotspot Advertising Platform

A production-oriented captive portal and advertising platform integrated with MikroTik RouterOS.

The system allows businesses to publish advertising campaigns that are presented to users connecting to a MikroTik HotSpot network. After completing the required advertisement, the platform automatically grants temporary Internet access through the RouterOS API.

Developed as part of the networking and software solutions portfolio of **Mint Evolution**.

---

## Features

- MikroTik RouterOS API integration
- Captive portal advertising
- Video and image advertisements
- Automatic temporary HotSpot access
- Daily Terms & Conditions acceptance
- Business and advertiser management
- Premium / Plus / Basic campaign plans
- Multiple advertising materials per business
- Campaign activation and expiration
- Campaign renewal cycles
- Historical statistics
- Current-cycle statistics
- Impression and conversion tracking
- CSV statistics export
- System logging and error monitoring
- HTTPS-ready deployment
- WireGuard private connectivity to MikroTik
- Responsive administrative dashboard

---

## User Flow

```text
Client
  |
  v
MikroTik HotSpot
  |
  v
Captive Portal
  |
  v
Terms & Conditions
(first access of the day)
  |
  v
Advertisement
  |
  v
Ad completion
  |
  v
PHP Backend
  |
  v
RouterOS API
  |
  v
Temporary HotSpot User
  |
  v
Internet Access
