<template>
  <CapacitySummaryImage v-if="isSummaryImagePage" />
  <CapacityManage v-else />
</template>

<script setup>
import CapacityManage from './views/CapacityManage.vue'
import CapacitySummaryImage from './views/CapacitySummaryImage.vue'

const isSummaryImagePage = window.location.pathname === '/summary-image'
</script>

<style>
* {
  margin: 0;
  padding: 0;
  box-sizing: border-box;
}

html,
body {
  width: 100%;
  height: 100%;
  font-family: 'Helvetica Neue', Helvetica, 'PingFang SC', 'Hiragino Sans GB', 'Microsoft YaHei', Arial, sans-serif;
}

#app {
  width: 100%;
  height: 100%;
}

.compact-dialog {
  max-width: 1220px;
  margin-top: 2vh !important;
  max-height: 92vh;
}

.compact-dialog .el-dialog__header {
  padding: 10px 12px 8px;
}

.compact-dialog .el-dialog__body {
  padding: 10px 12px 12px;
}

.compact-dialog .el-dialog__footer {
  padding: 8px 12px 12px;
}

.compact-dialog .el-dialog__headerbtn {
  top: 10px;
  right: 10px;
}
</style>
