# --- build stage ---
FROM node:22-alpine AS build

WORKDIR /app

COPY package.json package-lock.json ./
# npm install (not ci) tolerates platform-specific optional native deps
# (esbuild/oxc/emnapi) that a macOS-generated lockfile omits for linux/musl.
RUN npm install --no-audit --no-fund

COPY . .

# API base is baked into the client bundle at build time.
ARG NUXT_PUBLIC_API_BASE=http://localhost:8000/api
ENV NUXT_PUBLIC_API_BASE=$NUXT_PUBLIC_API_BASE
RUN npm run build

# --- runtime stage ---
FROM node:22-alpine AS runtime

WORKDIR /app

ENV NODE_ENV=production
ENV HOST=0.0.0.0
ENV PORT=3000

COPY --from=build /app/.output ./.output

# Run as the non-root user shipped with the base image.
USER node

EXPOSE 3000

HEALTHCHECK --interval=10s --timeout=5s --retries=6 --start-period=15s \
  CMD ["node", "-e", "fetch('http://127.0.0.1:3000/').then(r => process.exit(r.ok ? 0 : 1)).catch(() => process.exit(1))"]

CMD ["node", ".output/server/index.mjs"]
