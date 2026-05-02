FROM tomsik68/xampp:latest

# Copy your application into XAMPP htdocs
COPY . /opt/lampp/htdocs/

# Fix permissions (important for Apache)
RUN chmod -R 755 /opt/lampp/htdocs

# Expose Apache port
EXPOSE 80

# Start XAMPP
# CMD ["/opt/lampp/lampp", "start", "-f"]
CMD /opt/lampp/lampp startapache && \
    /opt/lampp/lampp startmysql && \
    tail -f /dev/null
