#!/bin/bash

sudo docker build -t crsimplcontainer.azurecr.io/rsnorlatch/simpl-container:latest .
sudo docker push crsimplcontainer.azurecr.io/rsnorlatch/simpl-container:latest
