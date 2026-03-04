function parseBooleanEnv(value, defaultValue) {
  if (value === undefined || value === null || value === '') {
    return defaultValue
  }

  const normalized = String(value).toLowerCase().trim()
  return normalized === '1' || normalized === 'true' || normalized === 'yes'
}

const config = {
  apiBaseUrl: import.meta.env.VITE_API_BASE_URL || '/api',
  useMockData: parseBooleanEnv(import.meta.env.VITE_USE_MOCK_DATA, false),
  allowMockFallback: parseBooleanEnv(import.meta.env.VITE_ALLOW_MOCK_FALLBACK, false),
  viewOnlyMode: parseBooleanEnv(import.meta.env.VITE_VIEW_ONLY_MODE, false)
}

export default config
