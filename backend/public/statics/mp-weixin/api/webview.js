"use strict";const e=require("../utils/request.js");exports.createWebviewTicket=function(t){return e.request.post("webview/ticket",{path:t})};
