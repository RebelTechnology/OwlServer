FROM node:16.5-buster

# Container with emsdk based on official node image. Built image size: 4.36GB

# install dependencies
RUN apt update && \
    DEBIAN_FRONTEND=noninteractive apt install -y -qq \
    build-essential make gcc-arm-none-eabi gcc \
    faust \
    php php-mongodb composer \
    python python-enum34 python-jinja2 python-nose2 \
    libasound2-dev libcurl4-openssl-dev pkg-config

# install emsdk and emcc
WORKDIR /api
RUN git clone --depth=1 https://github.com/emscripten-core/emsdk.git && cd emsdk && \
    ./emsdk install latest && ./emsdk activate latest && . ./emsdk_env.sh && cat ./emsdk_env.sh

ENV TOOLROOT=/usr/bin/
ENV PATH=/api/emsdk:/api/emsdk/upstream/emscripten:/api/emsdk/node/14.15.5_64bit/bin:$PATH
ENV EMSDK=/api/emsdk
ENV EM_CONFIG=/api/emsdk/.emscripten
ENV EM_CACHE=/api/emsdk/.emscripten_cache

ENV PATCH_FILES_SOURCE_PATH=/uploads/patch-files
ENV PATCH_BUILDER_PATH=/patch-builder/patch-builder.php
ENV HEAVY_BUILD_SCRIPT_PATH=/opt/OwlProgram/compile-heavy.sh
ENV BUILD_SOURCE_PATH=/patch-builder/build-src
ENV BUILD_TEMP_PATH=/patch-builder/build-tmp
ENV SYSEX_PATH=/patch-builder/build
ENV JS_PATH=/patch-builder/build-js
ENV C_PATH=/patch-builder/build-c
ENV JS_BUILD_TYPE=min
ENV NODE_ENV=production

# install OwlProgram and dependencies
RUN git clone --depth=1 -b develop https://github.com/pingdynasty/OwlProgram /opt/OwlProgram
WORKDIR /opt/OwlProgram/Tools
RUN yarn add uglify-js
# RUN git clone --depth=1 https://github.com/pingdynasty/hvcc.git
RUN wget -cq https://github.com/pingdynasty/FirmwareSender/releases/download/v0.2/FirmwareSender-linux64.zip && \    
    unzip FirmwareSender-linux64.zip -d /opt/OwlProgram/Tools && \
    chmod +x /opt/OwlProgram/Tools/FirmwareSender && chmod +x /opt/OwlProgram/Tools/FirmwareReceiver
WORKDIR /opt/OwlProgram
RUN git submodule init && \
    git submodule update && \
    EM_CACHE=/api/emsdk/.emscripten_cache EM_CONFIG=/api/emsdk/.emscripten make clean all minify

# install patch builder php scripts
COPY ./scripts/patch-builder /patch-builder/
RUN mkdir -p /uploads/patch-files && \
    mkdir /patch-builder/build-src && \
    mkdir /patch-builder/build-tmp && \
    mkdir /patch-builder/build-js && \
    mkdir /patch-builder/build-c
WORKDIR /patch-builder
RUN composer install

COPY ./api /api
WORKDIR /api
RUN yarn install

EXPOSE 3000

ENTRYPOINT /api/bin/www
CMD /api/bin/www
