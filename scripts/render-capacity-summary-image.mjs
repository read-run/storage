import { chromium } from 'playwright'
import { createServer } from 'vite'
import { mkdir, readFile } from 'node:fs/promises'
import path from 'node:path'
import process from 'node:process'

function parseArgs(argv) {
  const args = {}
  for (let index = 0; index < argv.length; index += 1) {
    const current = argv[index]
    if (!current.startsWith('--')) {
      continue
    }

    const key = current.slice(2)
    args[key] = argv[index + 1]
    index += 1
  }

  return args
}

function encodePayload(payload) {
  return Buffer.from(JSON.stringify(payload), 'utf8').toString('base64')
}

async function main() {
  const args = parseArgs(process.argv.slice(2))
  const output = args.output
  const payloadFile = args['payload-file']
  const width = Number(args.width || 1600)
  const height = Number(args.height || 900)
  const timeout = Number(args.timeout || 30000)
  const port = Number(args.port || 4174)

  if (!output) {
    throw new Error('Missing required argument: --output')
  }
  if (!payloadFile) {
    throw new Error('Missing required argument: --payload-file')
  }

  const payload = JSON.parse(await readFile(payloadFile, 'utf8'))

  await mkdir(path.dirname(output), { recursive: true })

  let server
  let browser

  try {
    server = await createServer({
      configFile: path.resolve(process.cwd(), 'vite.config.js'),
      server: {
        host: '127.0.0.1',
        port,
        strictPort: true,
        open: false
      }
    })
    await server.listen()

    browser = await chromium.launch({ headless: true })
    const page = await browser.newPage({
      viewport: { width, height },
      deviceScaleFactor: 1.5
    })

    const payloadBase64 = encodePayload(payload)
    const targetUrl = `http://127.0.0.1:${port}/summary-image?payload=${encodeURIComponent(payloadBase64)}`

    await page.goto(targetUrl, { waitUntil: 'domcontentloaded', timeout })
    await page.waitForSelector('[data-summary-image-ready="true"]', { timeout })
    await page.waitForSelector('[data-summary-image-root]', { timeout })

    const root = page.locator('[data-summary-image-root]')
    await root.screenshot({
      path: output,
      type: 'png'
    })

    console.log(JSON.stringify({
      success: true,
      output,
      width,
      height
    }))
  } finally {
    if (browser) {
      await browser.close()
    }
    if (server) {
      await server.close()
    }
  }
}

main().catch((error) => {
  console.error(error?.stack || String(error))
  process.exitCode = 1
})
