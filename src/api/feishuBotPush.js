import http from './http.js'
import config from '../config/index.js'
import {
  getMockFeishuBotPushConfig,
  testMockFeishuBotPush,
  updateMockFeishuBotPushConfig
} from '../mock/viewerData.js'

function normalizeError(error, fallback) {
  const message = error?.response?.data?.message || error?.message || ''
  return message || fallback
}

export async function getFeishuBotPushConfig() {
  if (config.useMockData) {
    return getMockFeishuBotPushConfig()
  }

  try {
    const response = await http.get('/feishu-bot-push-config')
    if (!response.data?.success) {
      throw new Error(response.data?.message || '加载飞书机器人推送配置失败')
    }
    return response.data.data || {}
  } catch (error) {
    if (config.allowMockFallback) {
      return getMockFeishuBotPushConfig()
    }
    throw new Error(normalizeError(error, '加载飞书机器人推送配置失败'))
  }
}

export async function updateFeishuBotPushConfig(payload) {
  if (config.viewOnlyMode || config.useMockData) {
    if (config.useMockData) {
      return updateMockFeishuBotPushConfig(payload)
    }
    throw new Error('查看版不支持修改飞书机器人推送配置')
  }

  try {
    const response = await http.put('/feishu-bot-push-config', payload)
    if (!response.data?.success) {
      throw new Error(response.data?.message || '保存飞书机器人推送配置失败')
    }
    return response.data.data || {}
  } catch (error) {
    throw new Error(normalizeError(error, '保存飞书机器人推送配置失败'))
  }
}

export async function getFeishuBotChats() {
  if (config.useMockData) {
    return []
  }

  try {
    const response = await http.get('/feishu-bot-push-config/chats')
    if (!response.data?.success) {
      throw new Error(response.data?.message || '获取群聊列表失败')
    }
    return response.data.data || []
  } catch (error) {
    throw new Error(normalizeError(error, '获取群聊列表失败'))
  }
}

export async function testFeishuBotPush() {
  if (config.useMockData) {
    return testMockFeishuBotPush()
  }
  if (config.viewOnlyMode) {
    throw new Error('查看版不支持测试发送')
  }

  try {
    const response = await http.post('/feishu-bot-push-config/test', null, {
      timeout: 180000
    })
    if (!response.data?.success) {
      throw new Error(response.data?.message || '测试发送失败')
    }
    return response.data.data || {}
  } catch (error) {
    throw new Error(normalizeError(error, '测试发送失败'))
  }
}
