import axios from 'axios'
import config from '../config/index.js'

const http = axios.create({
  baseURL: config.apiBaseUrl,
  timeout: 20000,
  headers: {
    'Content-Type': 'application/json'
  }
})

export default http
