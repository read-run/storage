<template>
  <div class="sync-config-management">
    <el-card class="management-header" shadow="never">
      <div class="header-row">
        <div>
          <div class="header-title">同步配置管理</div>
          <div class="header-subtitle">按业务分组配置，支持武汉/黄冈/天门独立维护与生效切换</div>
        </div>
        <el-button :loading="loading" size="small" @click="loadConfigs">刷新配置</el-button>
      </div>
    </el-card>

    <el-alert
      v-if="viewOnly"
      type="info"
      show-icon
      :closable="false"
      title="查看版仅支持查看配置，不支持保存和设为生效。"
      class="readonly-alert"
    />

    <el-card class="group-card" shadow="never">
      <template #header>
        <div class="group-title">飞书机器人推送</div>
      </template>

      <el-alert
        type="info"
        :closable="false"
        show-icon
        title="测试发送内容将按“库容汇总”界面样式生成图片，并以飞书图片消息发送"
        class="push-config-alert"
      />

      <el-form :model="feishuBotPushForm" label-position="top" size="small" class="push-config-form">
        <el-row :gutter="12">
          <el-col :xs="24" :sm="12" :md="8">
            <el-form-item label="推送开关">
              <el-switch v-model="feishuBotPushForm.isEnabled" :disabled="viewOnly || pushConfigLoading" />
            </el-form-item>
          </el-col>
          <el-col :xs="24" :sm="12" :md="8">
            <el-form-item label="推送时间">
              <el-time-select
                v-model="feishuBotPushForm.pushTime"
                start="00:00"
                step="00:30"
                end="23:30"
                placeholder="请选择推送时间"
                style="width: 100%"
                :disabled="viewOnly || pushConfigLoading"
              />
            </el-form-item>
          </el-col>
          <el-col :xs="24" :sm="12" :md="8">
            <el-form-item label="时区">
              <el-input :model-value="feishuBotPushForm.timezone || 'Asia/Shanghai'" readonly />
            </el-form-item>
          </el-col>
          <el-col :xs="24" :sm="12" :md="8">
            <el-form-item label="飞书接口域名">
              <el-input v-model="feishuBotPushForm.baseUrl" :disabled="viewOnly || pushConfigLoading" />
            </el-form-item>
          </el-col>
          <el-col :xs="24" :sm="12" :md="8">
            <el-form-item label="App ID">
              <el-input v-model="feishuBotPushForm.appId" :disabled="viewOnly || pushConfigLoading" />
            </el-form-item>
          </el-col>
          <el-col :xs="24" :sm="12" :md="8">
            <el-form-item label="App Secret">
              <el-input v-model="feishuBotPushForm.appSecret" :disabled="viewOnly || pushConfigLoading" />
            </el-form-item>
          </el-col>
          <el-col :xs="24" :sm="12" :md="12">
            <el-form-item label="接收人邮箱">
              <el-input v-model="feishuBotPushForm.ownerEmail" :disabled="viewOnly || pushConfigLoading" />
            </el-form-item>
          </el-col>
          <el-col :xs="24" :sm="12" :md="12">
            <el-form-item label="接收人手机号">
              <el-input v-model="feishuBotPushForm.ownerMobile" :disabled="viewOnly || pushConfigLoading" />
            </el-form-item>
          </el-col>
          <el-col :xs="24">
            <el-form-item label="推送目标群聊">
              <div class="group-chat-section">
                <div class="group-chat-toolbar">
                  <el-button
                    size="small"
                    :loading="chatsLoading"
                    :disabled="viewOnly || pushConfigLoading || !feishuBotPushForm.appId"
                    @click="handleFetchChats"
                  >
                    获取群聊列表
                  </el-button>
                  <span v-if="availableChats.length > 0" class="group-chat-hint">
                    共 {{ availableChats.length }} 个群聊，已选 {{ feishuBotPushForm.groupChatIds.length }} 个
                  </span>
                </div>
                <div v-if="availableChats.length > 0" class="group-chat-list">
                  <el-checkbox-group v-model="selectedChatIdValues" @change="handleChatSelectionChange">
                    <el-checkbox
                      v-for="chat in availableChats"
                      :key="chat.chat_id"
                      :value="chat.chat_id"
                      :disabled="viewOnly || pushConfigLoading"
                      class="group-chat-checkbox"
                    >
                      {{ chat.name || chat.chat_id }}
                      <span v-if="chat.description" class="chat-description">（{{ chat.description }}）</span>
                    </el-checkbox>
                  </el-checkbox-group>
                </div>
                <div v-else-if="feishuBotPushForm.groupChatIds.length > 0" class="group-chat-tags">
                  <el-tag
                    v-for="chat in feishuBotPushForm.groupChatIds"
                    :key="chat.chat_id"
                    closable
                    size="small"
                    class="group-chat-tag"
                    :disabled="viewOnly"
                    @close="handleRemoveChat(chat.chat_id)"
                  >
                    {{ chat.name || chat.chat_id }}
                  </el-tag>
                </div>
                <div v-else class="group-chat-empty">
                  点击"获取群聊列表"加载机器人已加入的群聊
                </div>
              </div>
            </el-form-item>
          </el-col>
          <el-col :xs="24" :sm="12" :md="8">
            <el-form-item>
              <el-checkbox v-model="feishuBotPushForm.skipSslVerify" :disabled="viewOnly || pushConfigLoading">
                跳过 SSL 校验
              </el-checkbox>
            </el-form-item>
          </el-col>
          <el-col :xs="24" :sm="12" :md="8">
            <el-form-item label="消息类型">
              <el-input :model-value="feishuBotPushForm.messageType || 'image'" readonly />
            </el-form-item>
          </el-col>
          <el-col :xs="24" :sm="12" :md="8">
            <el-form-item label="接收人摘要">
              <el-input :model-value="feishuBotPushForm.receiverDisplay || '-'" readonly />
            </el-form-item>
          </el-col>
          <el-col :xs="24" :sm="12" :md="12">
            <el-form-item label="解析状态">
              <el-input
                :model-value="formatStatusLine(feishuBotPushForm.lastResolveStatus, feishuBotPushForm.lastResolveMessage)"
                readonly
              />
            </el-form-item>
          </el-col>
          <el-col :xs="24" :sm="12" :md="8">
            <el-form-item label="最近解析时间">
              <el-input :model-value="feishuBotPushForm.lastResolvedAt || '-'" readonly />
            </el-form-item>
          </el-col>
          <el-col :xs="24" :sm="12" :md="8">
            <el-form-item label="最近推送状态">
              <el-input
                :model-value="formatStatusLine(feishuBotPushForm.lastPushStatus, feishuBotPushForm.lastPushMessage)"
                readonly
              />
            </el-form-item>
          </el-col>
          <el-col :xs="24" :sm="12" :md="8">
            <el-form-item label="最近推送时间">
              <el-input :model-value="feishuBotPushForm.lastPushAt || '-'" readonly />
            </el-form-item>
          </el-col>
          <el-col :xs="24" :sm="12" :md="8">
            <el-form-item label="最近图片渲染时间">
              <el-input :model-value="feishuBotPushForm.lastImageRenderedAt || '-'" readonly />
            </el-form-item>
          </el-col>
          <el-col :xs="24" :sm="12" :md="8">
            <el-form-item label="最近图片上传状态">
              <el-input
                :model-value="formatStatusLine(feishuBotPushForm.lastImageUploadStatus, feishuBotPushForm.lastImageUploadMessage)"
                readonly
              />
            </el-form-item>
          </el-col>
          <el-col :xs="24" :sm="12" :md="8">
            <el-form-item label="最近接收人来源">
              <el-input :model-value="feishuBotPushForm.resolvedFrom || '-'" readonly />
            </el-form-item>
          </el-col>
          <el-col :xs="24" :sm="12" :md="8">
            <el-form-item label="已解析 Open ID">
              <el-input :model-value="feishuBotPushForm.resolvedOpenIdMasked || '-'" readonly />
            </el-form-item>
          </el-col>
          <el-col :xs="24" :sm="12" :md="8">
            <el-form-item label="下次计划执行">
              <el-input :model-value="feishuBotPushForm.nextScheduledAt || '-'" readonly />
            </el-form-item>
          </el-col>
        </el-row>

        <div class="card-actions">
          <el-button
            type="primary"
            size="small"
            :loading="pushSaving"
            :disabled="viewOnly || pushConfigLoading"
            @click="handleSavePushConfig"
          >
            保存设置
          </el-button>
          <el-button
            type="warning"
            size="small"
            :loading="pushTesting"
            :disabled="viewOnly || pushConfigLoading"
            @click="handleTestPush"
          >
            测试发送
          </el-button>
        </div>
      </el-form>
    </el-card>

    <el-card
      v-for="group in GROUPS"
      :key="group.key"
      class="group-card"
      shadow="never"
    >
      <template #header>
        <div class="group-title">{{ group.title }}</div>
      </template>

      <el-row :gutter="12">
        <el-col
          v-for="warehouse in TARGET_WAREHOUSES"
          :key="`${group.key}-${warehouse.code}`"
          :xs="24"
          :sm="24"
          :md="12"
          :lg="8"
        >
          <el-card shadow="never" class="config-card">
            <template #header>
              <div class="config-card-header">
                <span>{{ warehouse.name }}</span>
                <el-tag
                  :type="getForm(group.key, warehouse.code).isActive ? 'success' : 'info'"
                  size="small"
                >
                  {{ getForm(group.key, warehouse.code).isActive ? '生效' : '未生效' }}
                </el-tag>
              </div>
            </template>

            <el-form
              :model="getForm(group.key, warehouse.code)"
              label-position="top"
              size="small"
            >
              <el-form-item label="配置名称">
                <el-input :model-value="getForm(group.key, warehouse.code).name" readonly />
              </el-form-item>
              <el-form-item label="最近同步时间">
                <el-input :model-value="getForm(group.key, warehouse.code).lastSyncAt || '-'" readonly />
              </el-form-item>

              <template v-if="group.formType === 'feishu'">
                <el-form-item label="飞书接口域名">
                  <el-input
                    v-model="getForm(group.key, warehouse.code).baseUrl"
                    :disabled="isFormReadonly(group.key, warehouse.code)"
                  />
                </el-form-item>
                <el-form-item label="App ID">
                  <el-input v-model="getForm(group.key, warehouse.code).appId" :disabled="isFormReadonly(group.key, warehouse.code)" />
                </el-form-item>
                <el-form-item label="App Secret">
                  <el-input
                    v-model="getForm(group.key, warehouse.code).appSecret"
                    show-password
                    :disabled="isFormReadonly(group.key, warehouse.code)"
                  />
                </el-form-item>
                <el-form-item label="App Token">
                  <el-input v-model="getForm(group.key, warehouse.code).appToken" :disabled="isFormReadonly(group.key, warehouse.code)" />
                </el-form-item>
                <el-form-item label="Table ID">
                  <el-input v-model="getForm(group.key, warehouse.code).tableId" :disabled="isFormReadonly(group.key, warehouse.code)" />
                </el-form-item>
                <el-form-item label="View ID">
                  <el-input v-model="getForm(group.key, warehouse.code).viewId" :disabled="isFormReadonly(group.key, warehouse.code)" />
                </el-form-item>
                <el-form-item>
                  <el-checkbox
                    v-model="getForm(group.key, warehouse.code).skipSslVerify"
                    :disabled="isFormReadonly(group.key, warehouse.code)"
                  >
                    跳过 SSL 校验
                  </el-checkbox>
                </el-form-item>
              </template>

              <template v-else>
                <el-form-item label="WMS 接口域名">
                  <el-input v-model="getForm(group.key, warehouse.code).baseUrl" :disabled="isFormReadonly(group.key, warehouse.code)" />
                </el-form-item>
                <el-form-item label="API Key / Cookie">
                  <el-input
                    v-model="getForm(group.key, warehouse.code).apiKey"
                    type="textarea"
                    :rows="2"
                    :disabled="isFormReadonly(group.key, warehouse.code)"
                  />
                </el-form-item>
                <el-form-item label="应用编码">
                  <el-input v-model="getForm(group.key, warehouse.code).appCode" :disabled="isFormReadonly(group.key, warehouse.code)" />
                </el-form-item>
                <el-form-item label="库存汇总路径">
                  <el-input
                    v-model="getForm(group.key, warehouse.code).inventorySummaryPath"
                    :disabled="isFormReadonly(group.key, warehouse.code)"
                  />
                </el-form-item>
                <el-form-item label="手工总库容">
                  <el-input-number
                    v-model="getForm(group.key, warehouse.code).manualTotalCapacity"
                    :min="0"
                    :precision="2"
                    :controls="false"
                    style="width: 100%"
                    :disabled="isFormReadonly(group.key, warehouse.code)"
                  />
                </el-form-item>
                <el-form-item label="备注">
                  <el-input
                    v-model="getForm(group.key, warehouse.code).description"
                    :disabled="isFormReadonly(group.key, warehouse.code)"
                  />
                </el-form-item>
                <el-form-item>
                  <el-checkbox
                    v-model="getForm(group.key, warehouse.code).skipSslVerify"
                    :disabled="isFormReadonly(group.key, warehouse.code)"
                  >
                    跳过 SSL 校验
                  </el-checkbox>
                </el-form-item>
              </template>

              <el-alert
                v-if="showInheritedHint(group.key, warehouse.code)"
                title="继承武汉回货计划-飞书配置"
                type="info"
                :closable="false"
                show-icon
                class="inherited-config-alert"
              />

              <div class="card-actions">
                <el-button
                  v-if="canSaveOrActivate(group.key, warehouse.code)"
                  type="primary"
                  size="small"
                  :disabled="isFormReadonly(group.key, warehouse.code)"
                  :loading="savingKey === `${group.key}:${warehouse.code}`"
                  @click="handleSave(group, warehouse)"
                >
                  保存
                </el-button>
                <el-button
                  v-if="canSaveOrActivate(group.key, warehouse.code)"
                  type="success"
                  size="small"
                  :disabled="isFormReadonly(group.key, warehouse.code) || !getForm(group.key, warehouse.code).id"
                  :loading="activatingKey === `${group.key}:${warehouse.code}`"
                  @click="handleActivate(group, warehouse)"
                >
                  设为生效
                </el-button>
                <el-button
                  size="small"
                  @click="resetForm(group.key, warehouse.code)"
                >
                  重置
                </el-button>
              </div>
            </el-form>
          </el-card>
        </el-col>
      </el-row>
    </el-card>
  </div>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue'
import { ElMessage } from 'element-plus'
import { getFeishuBotChats, getFeishuBotPushConfig, testFeishuBotPush, updateFeishuBotPushConfig } from '../api/feishuBotPush.js'
import { activateSyncConfig, getSyncConfigs, saveSyncConfig } from '../api/syncConfig.js'

const props = defineProps({
  viewOnly: {
    type: Boolean,
    default: false
  }
})

const emit = defineEmits(['updated'])

const TARGET_WAREHOUSES = [
  { code: 'wuhan', name: '武汉仓' },
  { code: 'huanggang', name: '黄冈仓' },
  { code: 'tianmen', name: '天门仓' }
]

const GROUPS = [
  { key: 'capacity-feishu', title: '第一板块：武汉仓库容-飞书、黄冈仓库容-飞书、天门仓库容-飞书', formType: 'feishu' },
  { key: 'capacity-wms', title: '第二板块：武汉仓库容-WMS、黄冈仓库容-WMS、天门仓库容-WMS', formType: 'wms' },
  { key: 'return-plan-feishu', title: '第三板块：武汉仓回货计划-飞书、黄冈仓回货计划-飞书、天门仓回货计划-飞书', formType: 'feishu' },
  { key: 'arrival-status-feishu', title: '第四板块：武汉仓到货情况-飞书、黄冈仓到货情况-飞书、天门仓到货情况-飞书', formType: 'feishu' },
  { key: 'arrival-status-wms', title: '第五板块：武汉仓到货情况-WMS、黄冈仓到货情况-WMS、天门仓到货情况-WMS', formType: 'wms' }
]

const loading = ref(false)
const pushConfigLoading = ref(false)
const pushSaving = ref(false)
const pushTesting = ref(false)
const chatsLoading = ref(false)
const availableChats = ref([])
const savingKey = ref('')
const activatingKey = ref('')
const formStore = reactive({})
const initialFormStore = ref({})
const feishuBotPushForm = reactive({
  scene: 'capacity_summary_daily',
  isEnabled: true,
  pushTime: '08:30',
  timezone: 'Asia/Shanghai',
  baseUrl: '',
  appId: '',
  appSecret: '',
  ownerEmail: '',
  ownerMobile: '',
  skipSslVerify: false,
  groupChatIds: [],
  messageType: 'image',
  receiverDisplay: '',
  resolvedOpenIdMasked: '',
  resolvedFrom: '',
  lastResolvedAt: '',
  lastResolveStatus: '',
  lastResolveMessage: '',
  lastPushAt: '',
  lastPushStatus: '',
  lastPushTrigger: '',
  lastPushMessage: '',
  lastPushedBusinessDate: '',
  lastImageRenderedAt: '',
  lastImageUploadStatus: '',
  lastImageUploadMessage: '',
  nextScheduledAt: ''
})

function clone(value) {
  return JSON.parse(JSON.stringify(value))
}

function getGroupConfigs(payload, groupKey) {
  if (groupKey === 'capacity-feishu') return payload.capacityFeishuConfigs || payload.feishuConfigs || []
  if (groupKey === 'capacity-wms') return payload.capacityWmsConfigs || payload.wmsConfigs || []
  if (groupKey === 'return-plan-feishu') return payload.returnPlanFeishuConfigs || payload.arrivalFeishuConfigs || []
  if (groupKey === 'arrival-status-feishu') return payload.arrivalStatusFeishuConfigs || []
  if (groupKey === 'arrival-status-wms') return payload.arrivalStatusWmsConfigs || []
  return []
}

function getDefaultActiveMap(payload, groupKey) {
  if (groupKey === 'capacity-feishu') return payload.activeFeishuConfigIds || {}
  if (groupKey === 'capacity-wms') return payload.activeWmsConfigIds || {}
  if (groupKey === 'return-plan-feishu') return payload.activeArrivalFeishuConfigIds || {}
  return {}
}

function getActiveMap(payload, groupKey) {
  const groupMap = payload.activeConfigIds?.[groupKey]
  if (groupMap && typeof groupMap === 'object') {
    return groupMap
  }
  return getDefaultActiveMap(payload, groupKey)
}

function createBaseForm(group, warehouseCode) {
  const base = {
    id: null,
    name: buildDefaultName(group.key, warehouseCode),
    warehouseCode,
    lastSyncAt: '',
    isActive: false,
    skipSslVerify: false,
    editable: true,
    inheritsFromWarehouse: null,
    effectiveConfigWarehouse: warehouseCode
  }

  if (group.formType === 'feishu') {
    return {
      ...base,
      baseUrl: 'https://open.feishu.cn',
      appId: '',
      appSecret: '',
      appToken: '',
      tableId: '',
      viewId: ''
    }
  }

  return {
    ...base,
    baseUrl: '',
    apiKey: '',
    appCode: '',
    inventorySummaryPath: '/api/wms/report/location/inventory/get_inventory_summary',
    manualTotalCapacity: null,
    description: ''
  }
}

function buildDefaultName(groupKey, warehouseCode) {
  const map = {
    wuhan: '武汉仓',
    huanggang: '黄冈仓',
    tianmen: '天门仓'
  }
  const prefix = map[warehouseCode] || warehouseCode
  if (groupKey === 'capacity-feishu') return `${prefix}库容-飞书`
  if (groupKey === 'capacity-wms') return `${prefix}库容-WMS`
  if (groupKey === 'return-plan-feishu') return `${prefix}回货计划-飞书`
  if (groupKey === 'arrival-status-feishu') return `${prefix}到货情况-飞书`
  return `${prefix}到货情况-WMS`
}

function toForm(group, warehouseCode, row, activeMap) {
  const base = createBaseForm(group, warehouseCode)
  if (!row) {
    return base
  }

  const next = {
    ...base,
    id: row.id || null,
    name: row.name || base.name,
    lastSyncAt: row.lastSyncAt || '',
    isActive: Boolean(activeMap?.[warehouseCode] === row.id || row.isActive),
    editable: row.editable !== false,
    inheritsFromWarehouse: row.inheritsFromWarehouse || null,
    effectiveConfigWarehouse: row.effectiveConfigWarehouse || warehouseCode
  }

  if (group.formType === 'feishu') {
    return {
      ...next,
      baseUrl: row.baseUrl || base.baseUrl,
      appId: row.appId || '',
      appSecret: row.appSecret || '',
      appToken: row.appToken || '',
      tableId: row.tableId || '',
      viewId: row.viewId || '',
      skipSslVerify: Boolean(row.skipSslVerify)
    }
  }

  return {
    ...next,
    baseUrl: row.baseUrl || '',
    apiKey: row.apiKey || '',
    appCode: row.appCode || '',
    inventorySummaryPath: row.inventorySummaryPath || base.inventorySummaryPath,
    manualTotalCapacity: row.manualTotalCapacity ?? null,
    skipSslVerify: Boolean(row.skipSslVerify),
    description: row.description || ''
  }
}

function getForm(groupKey, warehouseCode) {
  if (!formStore[groupKey]) {
    formStore[groupKey] = {}
  }
  if (!formStore[groupKey][warehouseCode]) {
    const group = GROUPS.find((item) => item.key === groupKey)
    formStore[groupKey][warehouseCode] = createBaseForm(group, warehouseCode)
  }
  return formStore[groupKey][warehouseCode]
}

function isFormReadonly(groupKey, warehouseCode) {
  const form = getForm(groupKey, warehouseCode)
  return props.viewOnly || form.editable === false
}

function canSaveOrActivate(groupKey, warehouseCode) {
  const form = getForm(groupKey, warehouseCode)
  return form.editable !== false
}

function showInheritedHint(groupKey, warehouseCode) {
  if (groupKey !== 'return-plan-feishu') {
    return false
  }

  const form = getForm(groupKey, warehouseCode)
  return form.inheritsFromWarehouse === 'wuhan' && warehouseCode !== 'wuhan'
}

function resetForm(groupKey, warehouseCode) {
  const snapshot = initialFormStore.value?.[groupKey]?.[warehouseCode]
  if (!snapshot) return
  formStore[groupKey][warehouseCode] = clone(snapshot)
}

function buildSavePayload(group, form) {
  if (group.formType === 'feishu') {
    return {
      warehouse_code: form.warehouseCode,
      base_url: (form.baseUrl || '').trim(),
      app_id: (form.appId || '').trim(),
      app_secret: (form.appSecret || '').trim(),
      app_token: form.appToken ? form.appToken.trim() : null,
      table_id: form.tableId ? form.tableId.trim() : null,
      view_id: form.viewId ? form.viewId.trim() : null,
      skip_ssl_verify: Boolean(form.skipSslVerify),
      is_active: true
    }
  }

  return {
    warehouse_code: form.warehouseCode,
    base_url: (form.baseUrl || '').trim(),
    api_key: form.apiKey ? form.apiKey.trim() : null,
    app_code: form.appCode ? form.appCode.trim() : null,
    inventory_summary_path: form.inventorySummaryPath ? form.inventorySummaryPath.trim() : null,
    manual_total_capacity: form.manualTotalCapacity === null || form.manualTotalCapacity === undefined
      ? null
      : Number(form.manualTotalCapacity),
    skip_ssl_verify: Boolean(form.skipSslVerify),
    description: form.description ? form.description.trim() : null,
    is_active: true
  }
}

async function loadConfigs() {
  loading.value = true
  try {
    const payload = await getSyncConfigs()
    const nextInitial = {}

    GROUPS.forEach((group) => {
      const groupRows = getGroupConfigs(payload, group.key)
      const activeMap = getActiveMap(payload, group.key)
      const rowMap = new Map(groupRows.map((row) => [row.warehouseCode, row]))
      if (!formStore[group.key]) {
        formStore[group.key] = {}
      }
      nextInitial[group.key] = {}

      TARGET_WAREHOUSES.forEach((warehouse) => {
        const form = toForm(group, warehouse.code, rowMap.get(warehouse.code), activeMap)
        formStore[group.key][warehouse.code] = form
        nextInitial[group.key][warehouse.code] = clone(form)
      })
    })

    initialFormStore.value = nextInitial
  } catch (error) {
    ElMessage.error(error.message || '加载同步配置失败')
  } finally {
    loading.value = false
  }
}

const selectedChatIdValues = ref([])

async function handleFetchChats() {
  chatsLoading.value = true
  try {
    const chats = await getFeishuBotChats()
    availableChats.value = chats
    selectedChatIdValues.value = feishuBotPushForm.groupChatIds.map((c) => c.chat_id)
    ElMessage.success(`已获取 ${chats.length} 个群聊`)
  } catch (error) {
    ElMessage.error(error.message || '获取群聊列表失败')
  } finally {
    chatsLoading.value = false
  }
}

function handleChatSelectionChange(checkedValues) {
  feishuBotPushForm.groupChatIds = checkedValues.map((chatId) => {
    const chat = availableChats.value.find((c) => c.chat_id === chatId)
    return { chat_id: chatId, name: chat?.name || chatId }
  })
}

function handleRemoveChat(chatId) {
  feishuBotPushForm.groupChatIds = feishuBotPushForm.groupChatIds.filter((c) => c.chat_id !== chatId)
  selectedChatIdValues.value = selectedChatIdValues.value.filter((id) => id !== chatId)
}

async function loadPushConfig() {
  pushConfigLoading.value = true
  try {
    const payload = await getFeishuBotPushConfig()
    feishuBotPushForm.scene = payload.scene || 'capacity_summary_daily'
    feishuBotPushForm.isEnabled = payload.isEnabled !== false
    feishuBotPushForm.pushTime = payload.pushTime || '08:30'
    feishuBotPushForm.timezone = payload.timezone || 'Asia/Shanghai'
    feishuBotPushForm.baseUrl = payload.baseUrl || ''
    feishuBotPushForm.appId = payload.appId || ''
    feishuBotPushForm.appSecret = payload.appSecret || ''
    feishuBotPushForm.ownerEmail = payload.ownerEmail || ''
    feishuBotPushForm.ownerMobile = payload.ownerMobile || ''
    feishuBotPushForm.skipSslVerify = Boolean(payload.skipSslVerify)
    feishuBotPushForm.messageType = payload.messageType || 'image'
    feishuBotPushForm.receiverDisplay = payload.receiverDisplay || '-'
    feishuBotPushForm.resolvedOpenIdMasked = payload.resolvedOpenIdMasked || ''
    feishuBotPushForm.resolvedFrom = payload.resolvedFrom || ''
    feishuBotPushForm.lastResolvedAt = payload.lastResolvedAt || ''
    feishuBotPushForm.lastResolveStatus = payload.lastResolveStatus || ''
    feishuBotPushForm.lastResolveMessage = payload.lastResolveMessage || ''
    feishuBotPushForm.lastPushAt = payload.lastPushAt || ''
    feishuBotPushForm.lastPushStatus = payload.lastPushStatus || ''
    feishuBotPushForm.lastPushTrigger = payload.lastPushTrigger || ''
    feishuBotPushForm.lastPushMessage = payload.lastPushMessage || ''
    feishuBotPushForm.lastPushedBusinessDate = payload.lastPushedBusinessDate || ''
    feishuBotPushForm.lastImageRenderedAt = payload.lastImageRenderedAt || ''
    feishuBotPushForm.lastImageUploadStatus = payload.lastImageUploadStatus || ''
    feishuBotPushForm.lastImageUploadMessage = payload.lastImageUploadMessage || ''
    feishuBotPushForm.nextScheduledAt = payload.nextScheduledAt || ''
    feishuBotPushForm.groupChatIds = Array.isArray(payload.groupChatIds) ? payload.groupChatIds : []
    selectedChatIdValues.value = feishuBotPushForm.groupChatIds.map((c) => c.chat_id)
  } catch (error) {
    ElMessage.error(error.message || '加载飞书机器人推送配置失败')
  } finally {
    pushConfigLoading.value = false
  }
}

function formatStatusLine(status, message) {
  if (!status && !message) return '-'
  if (!status) return message || '-'

  const map = {
    success: '成功',
    failed: '失败',
    skipped: '跳过'
  }
  const statusText = map[status] || status
  return message ? `${statusText}：${message}` : statusText
}

async function handleSavePushConfig() {
  if (!feishuBotPushForm.baseUrl || !feishuBotPushForm.appId || !feishuBotPushForm.appSecret) {
    ElMessage.warning('请完整填写飞书连接配置')
    return
  }
  const hasContact = feishuBotPushForm.ownerEmail || feishuBotPushForm.ownerMobile
  const hasGroupChats = feishuBotPushForm.groupChatIds.length > 0
  if (!hasContact && !hasGroupChats) {
    ElMessage.warning('请至少配置一个推送目标（联系人邮箱/手机号 或 群聊）')
    return
  }
  if (feishuBotPushForm.ownerEmail && !isValidEmail(feishuBotPushForm.ownerEmail)) {
    ElMessage.warning('接收人邮箱格式不正确')
    return
  }

  pushSaving.value = true
  try {
    await updateFeishuBotPushConfig({
      is_enabled: Boolean(feishuBotPushForm.isEnabled),
      push_time: feishuBotPushForm.pushTime || '08:30',
      base_url: feishuBotPushForm.baseUrl || '',
      app_id: feishuBotPushForm.appId || '',
      app_secret: feishuBotPushForm.appSecret || '',
      owner_email: feishuBotPushForm.ownerEmail || '',
      owner_mobile: feishuBotPushForm.ownerMobile || '',
      skip_ssl_verify: Boolean(feishuBotPushForm.skipSslVerify),
      group_chat_ids: feishuBotPushForm.groupChatIds
    })
    await loadPushConfig()
    ElMessage.success('飞书机器人推送设置已保存')
  } catch (error) {
    ElMessage.error(error.message || '保存飞书机器人推送设置失败')
  } finally {
    pushSaving.value = false
  }
}

async function handleTestPush() {
  pushTesting.value = true
  try {
    await testFeishuBotPush()
    await loadPushConfig()
    ElMessage.success('测试发送成功，请到飞书查看')
  } catch (error) {
    ElMessage.error(error.message || '测试发送失败')
  } finally {
    pushTesting.value = false
  }
}

function isValidEmail(value) {
  return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(String(value || '').trim())
}

async function handleSave(group, warehouse) {
  const form = getForm(group.key, warehouse.code)
  if (isFormReadonly(group.key, warehouse.code)) {
    ElMessage.warning('当前配置为只读，无法保存。')
    return
  }
  if (group.formType === 'feishu' && (!form.baseUrl || !form.appId || !form.appSecret)) {
    ElMessage.warning('请完整填写飞书配置字段')
    return
  }
  if (group.formType === 'wms' && !form.baseUrl) {
    ElMessage.warning('请填写 WMS 接口域名')
    return
  }

  const key = `${group.key}:${warehouse.code}`
  savingKey.value = key
  try {
    const payload = buildSavePayload(group, form)
    await saveSyncConfig(group.key, payload, form.id || null)
    await loadConfigs()
    emit('updated')
    ElMessage.success('配置已保存')
  } catch (error) {
    ElMessage.error(error.message || '保存配置失败')
  } finally {
    savingKey.value = ''
  }
}

async function handleActivate(group, warehouse) {
  const form = getForm(group.key, warehouse.code)
  if (isFormReadonly(group.key, warehouse.code)) {
    ElMessage.warning('当前配置为只读，无法设为生效。')
    return
  }
  if (!form.id) {
    ElMessage.warning('请先保存配置，再设为生效')
    return
  }

  const key = `${group.key}:${warehouse.code}`
  activatingKey.value = key
  try {
    await activateSyncConfig(group.key, form.id, warehouse.code)
    await loadConfigs()
    emit('updated')
    ElMessage.success('已设为生效配置')
  } catch (error) {
    ElMessage.error(error.message || '设为生效失败')
  } finally {
    activatingKey.value = ''
  }
}

onMounted(() => {
  loadConfigs()
  loadPushConfig()
})
</script>

<style scoped>
.sync-config-management {
  margin: 14px 16px;
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.management-header {
  border: 1px solid #e4e7ed;
}

.header-row {
  display: flex;
  justify-content: space-between;
  gap: 12px;
  align-items: center;
}

.header-title {
  font-size: 16px;
  font-weight: 600;
  color: #303133;
}

.header-subtitle {
  margin-top: 4px;
  color: #909399;
  font-size: 12px;
}

.readonly-alert {
  margin-top: -2px;
}

.group-card {
  border: 1px solid #e4e7ed;
}

.push-config-form {
  width: 100%;
}

.push-config-alert {
  margin-bottom: 12px;
}

.group-title {
  font-size: 14px;
  font-weight: 600;
  color: #303133;
}

.config-card {
  margin-bottom: 12px;
}

.config-card-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 8px;
}

.card-actions {
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
}

.inherited-config-alert {
  margin-bottom: 10px;
}

.group-chat-section {
  width: 100%;
}

.group-chat-toolbar {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-bottom: 8px;
}

.group-chat-hint {
  color: #909399;
  font-size: 12px;
}

.group-chat-list {
  border: 1px solid #e4e7ed;
  border-radius: 4px;
  padding: 8px 12px;
  max-height: 200px;
  overflow-y: auto;
}

.group-chat-checkbox {
  display: flex;
  margin-right: 0;
  margin-bottom: 4px;
}

.chat-description {
  color: #909399;
  font-size: 12px;
}

.group-chat-tags {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
}

.group-chat-tag {
  max-width: 240px;
  overflow: hidden;
  text-overflow: ellipsis;
}

.group-chat-empty {
  color: #c0c4cc;
  font-size: 12px;
}
</style>

