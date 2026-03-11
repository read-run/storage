import http from './http.js'
import config from '../config/index.js'
import { getMockSyncConfigs } from '../mock/viewerData.js'

const GROUP_ENDPOINTS = {
  'capacity-feishu': '/sync-configs/feishu',
  'capacity-wms': '/sync-configs/wms',
  'return-plan-feishu': '/sync-configs/arrival-feishu',
  'arrival-status-feishu': '/sync-configs/arrival-feishu',
  'arrival-status-wms': '/sync-configs/arrival-wms'
}

function normalizeError(error, fallback) {
  const status = error?.response?.status
  const serverMessage = error?.response?.data?.message
  if (status === 503 && serverMessage) {
    return serverMessage
  }

  const rawMessage = serverMessage || error?.message || ''
  if (
    /SQLSTATE|HY000|\b2002\b|ECONNREFUSED|Connection refused|php_network_getaddresses|cannot connect|无法连接/i.test(rawMessage)
  ) {
    return '数据库服务不可用，请检查后端和 MySQL 是否已启动。'
  }

  return rawMessage || fallback
}

function assertWritableMode() {
  if (config.viewOnlyMode || config.useMockData) {
    throw new Error('查看版不支持修改同步配置')
  }
}

function resolveGroupEndpoint(group) {
  const endpoint = GROUP_ENDPOINTS[group]
  if (!endpoint) {
    throw new Error(`未知同步配置分组: ${group}`)
  }
  return endpoint
}

function resolveArrivalBusinessType(group, payload = {}) {
  if (group === 'return-plan-feishu') {
    return payload.business_type || 'return_plan'
  }
  if (group === 'arrival-status-feishu') {
    return payload.business_type || 'arrival_status'
  }
  return null
}

function withGroupPayload(group, payload = {}) {
  const nextPayload = { ...payload }
  const businessType = resolveArrivalBusinessType(group, payload)
  if (businessType) {
    nextPayload.business_type = businessType
  }
  return nextPayload
}

function assertReturnPlanWriteAllowed(group, payload = {}, warehouseCode = null) {
  if (group !== 'return-plan-feishu') {
    return
  }

  const targetWarehouse = (warehouseCode || payload.warehouse_code || '').trim()
  if (!targetWarehouse) {
    return
  }

  if (targetWarehouse !== 'wuhan') {
    throw new Error('黄冈/天门回货计划-飞书配置继承武汉仓，不支持单独保存或设为生效。')
  }
}

export async function getSyncConfigs() {
  if (config.useMockData) {
    return getMockSyncConfigs()
  }

  try {
    const response = await http.get('/sync-configs')
    if (!response.data?.success) {
      throw new Error(response.data?.message || '加载同步配置失败')
    }
    return response.data.data || {}
  } catch (error) {
    if (config.allowMockFallback) {
      return getMockSyncConfigs()
    }
    throw new Error(normalizeError(error, '加载同步配置失败'))
  }
}

export async function saveSyncConfig(group, payload, id = null) {
  assertWritableMode()
  assertReturnPlanWriteAllowed(group, payload)
  const endpoint = resolveGroupEndpoint(group)
  const requestPayload = withGroupPayload(group, payload)

  try {
    const response = id
      ? await http.put(`${endpoint}/${id}`, requestPayload)
      : await http.post(endpoint, requestPayload)
    if (!response.data?.success) {
      throw new Error(response.data?.message || '保存同步配置失败')
    }
    return response.data.data
  } catch (error) {
    throw new Error(normalizeError(error, '保存同步配置失败'))
  }
}

export async function activateSyncConfig(group, id, warehouseCode) {
  assertWritableMode()
  assertReturnPlanWriteAllowed(group, {}, warehouseCode)
  const endpoint = resolveGroupEndpoint(group)
  const payload = {
    warehouse_code: warehouseCode || null
  }
  const businessType = resolveArrivalBusinessType(group)
  if (businessType) {
    payload.business_type = businessType
  }

  try {
    const response = await http.post(`${endpoint}/${id}/activate`, payload)
    if (!response.data?.success) {
      throw new Error(response.data?.message || '启用同步配置失败')
    }
    return response.data.data
  } catch (error) {
    throw new Error(normalizeError(error, '启用同步配置失败'))
  }
}

export async function createFeishuConfig(payload) {
  return saveSyncConfig('capacity-feishu', payload)
}

export async function updateFeishuConfig(id, payload) {
  return saveSyncConfig('capacity-feishu', payload, id)
}

export async function deleteFeishuConfig(id) {
  assertWritableMode()
  try {
    const response = await http.delete(`/sync-configs/feishu/${id}`)
    if (!response.data?.success) {
      throw new Error(response.data?.message || '删除飞书配置失败')
    }
    return true
  } catch (error) {
    throw new Error(normalizeError(error, '删除飞书配置失败'))
  }
}

export async function activateFeishuConfig(id, warehouseCode) {
  return activateSyncConfig('capacity-feishu', id, warehouseCode)
}

export async function createArrivalFeishuConfig(payload) {
  return saveSyncConfig('return-plan-feishu', payload)
}

export async function updateArrivalFeishuConfig(id, payload) {
  return saveSyncConfig('return-plan-feishu', payload, id)
}

export async function activateArrivalFeishuConfig(id, warehouseCode) {
  return activateSyncConfig('return-plan-feishu', id, warehouseCode || 'wuhan')
}

export async function createWmsConfig(payload) {
  return saveSyncConfig('capacity-wms', payload)
}

export async function updateWmsConfig(id, payload) {
  return saveSyncConfig('capacity-wms', payload, id)
}

export async function deleteWmsConfig(id) {
  assertWritableMode()
  try {
    const response = await http.delete(`/sync-configs/wms/${id}`)
    if (!response.data?.success) {
      throw new Error(response.data?.message || '删除 WMS 配置失败')
    }
    return true
  } catch (error) {
    throw new Error(normalizeError(error, '删除 WMS 配置失败'))
  }
}

export async function activateWmsConfig(id, warehouseCode) {
  return activateSyncConfig('capacity-wms', id, warehouseCode)
}
