# syntax=docker/dockerfile:1.7

FROM node:22.23.5-alpine3.24

WORKDIR /var/www/html

COPY package.json package-lock.json ./

RUN npm ci --no-audit --no-fund

COPY . .

RUN mkdir -p /var/www/html/node_modules \
    && chown -R node:node /var/www/html

USER node

ENV HOME=/tmp

EXPOSE 5175

CMD ["npm", "run", "dev", "--", "--host", "0.0.0.0"]
